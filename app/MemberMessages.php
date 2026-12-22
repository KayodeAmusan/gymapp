<?php

namespace App;

use App\Models\Member;
use App\Models\MemberAlert;
use App\Models\Subscription;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class MemberMessages
{
    public const TOPICS = ['welcome' => 'Registration', 'payment' => 'Payment received', 'activation' => 'Membership activated', 'renewal' => 'Membership renewed', 'expiry' => 'Expiry reminder', 'low' => 'Low visit balance'];

    public static function options($branch): array
    {
        $saved = json_decode($branch->alert_preferences ?? '{}', true);

        return array_replace(['email' => array_keys(self::TOPICS), 'sms' => array_keys(self::TOPICS), 'days' => 3, 'visits' => 2], $saved ?? []);
    }

    public static function ready(string $channel): bool
    {
        if ($channel === 'sms') {
            return BulkSmsNigeria::ready();
        }

        return config('alerts.email') && (app()->runningUnitTests() || ! in_array(config('mail.default'), ['log', 'array'], true));
    }

    private static function recipient(Member $m, string $channel): ?string
    {
        if (! $m->user->enabled) {
            return null;
        }
        if ($channel === 'sms') {
            return $m->sms_opted_at ? BulkSmsNigeria::number($m->phone) : null;
        }

        return $m->email_alerts ? $m->user->email : null;
    }

    public static function enqueue(Member $m, string $topic, string $body, ?Subscription $sub = null): void
    {
        $branch = DB::table('branches')->find($m->user->branch_id);
        $settings = self::options($branch);
        foreach (['email', 'sms'] as $channel) {
            if (! self::ready($channel) || ! in_array($topic, $settings[$channel], true)) {
                continue;
            }
            $to = self::recipient($m, $channel);
            if (! $to) {
                continue;
            }
            if ($channel === 'sms' && $topic === 'welcome' && MemberAlert::whereTopic('welcome')->whereChannel('sms')->whereRecipientHash(hash_hmac('sha256', $to, config('app.key')))->where('created_at', '>=', now()->subDay())->exists()) {
                continue;
            }
            $event = implode('-', [$channel, $topic, $m->id, $sub?->id ?? 0]);
            try {
                MemberAlert::firstOrCreate(['event_key' => $event], ['member_id' => $m->id, 'branch_id' => $branch->id, 'subscription_id' => $sub?->id, 'topic' => $topic, 'channel' => $channel, 'body' => $body, 'recipient_hash' => hash_hmac('sha256', $to, config('app.key')), 'due_at' => now()]);
            } catch (UniqueConstraintViolationException $e) {
                if (! MemberAlert::whereEventKey($event)->exists()) {
                    throw $e;
                }
            }
        }
    }

    public static function activation(Member $m, Subscription $s): void
    {
        $renew = $s->change_kind === 'renew';
        $zone = DB::table('branches')->find($m->user->branch_id)->timezone;
        $start = $s->starts_at->copy()->setTimezone($zone)->format('j M Y');
        self::enqueue($m, $renew ? 'renewal' : 'activation', ($renew ? 'Your gym membership has been renewed' : 'Your gym membership is confirmed').'. Start date: '.$start.'. See your member portal for details.', $s);
    }

    public static function low(Member $m, Subscription $s): void
    {
        if ($s->remaining === null || $s->remaining > 50) {
            return;
        }
        $prefs = self::options(DB::table('branches')->find($m->user->branch_id));
        if ($s->remaining <= $prefs['visits']) {
            self::enqueue($m, 'low', 'Your gym visit balance is low. Check the member portal for your remaining visits and renewal options.', $s);
        }
    }

    public static function reminders(): void
    {
        foreach (DB::table('branches')->get() as $branch) {
            $settings = self::options($branch);
            $until = now($branch->timezone)->addDays($settings['days'])->endOfDay()->utc();
            Subscription::whereStatus('active')->whereIn('payment_status', ['paid', 'waived'])->where('starts_at', '<=', now())->where('ends_at', '>', now())->where('ends_at', '<=', $until)
                ->whereIn('member_id', Member::at($branch->id)->select('members.id'))->chunkById(100, function ($subs) use ($branch) {
                    foreach ($subs as $sub) {
                        if ($sub->state !== 'active' || self::renewed($sub)) {
                            continue;
                        }
                        $date = $sub->ends_at->copy()->setTimezone($branch->timezone)->format('j M Y H:i');
                        self::enqueue(Member::findOrFail($sub->member_id), 'expiry', 'Your gym membership expires on '.$date.' local gym time. Renew in your member portal.', $sub);
                    }
                });
        }
    }

    private static function renewed(Subscription $sub): bool
    {
        return Subscription::wherePreviousId($sub->id)->whereStatus('active')->whereIn('payment_status', ['paid', 'waived'])->exists();
    }

    private function valid(MemberAlert $a, $branch, Member $m): bool
    {
        $prefs = self::options($branch);
        if ($m->user->branch_id != $branch->id || ! in_array($a->topic, $prefs[$a->channel], true) || ! self::ready($a->channel)) {
            return false;
        }
        if (! in_array($a->topic, ['low', 'expiry'], true)) {
            return true;
        }
        $sub = Subscription::find($a->subscription_id);
        if (! $sub || self::renewed($sub)) {
            return false;
        }
        if ($a->topic === 'low') {
            return in_array($sub->state, ['active', 'exhausted']) && $sub->remaining !== null && $sub->remaining <= $prefs['visits'];
        }

        return $sub->state === 'active' && $sub->ends_at?->lte(now($branch->timezone)->addDays($prefs['days'])->endOfDay());
    }

    public function process(int $id): void
    {
        $claim = MemberAlert::whereKey($id)->whereStatus('queued')->where('due_at', '<=', now())->update(['status' => 'sending', 'attempts' => DB::raw('attempts+1')]);
        if (! $claim) {
            return;
        }
        $a = MemberAlert::findOrFail($id);
        try {
            $m = Member::findOrFail($a->member_id);
            $branch = DB::table('branches')->find($a->branch_id);
            $brand = Brand::current();
            $to = self::recipient($m, $a->channel);
            if (! $to || ! hash_equals($a->recipient_hash, hash_hmac('sha256', $to, config('app.key'))) || ! $this->valid($a, $branch, $m)) {
                $a->update(['status' => 'skipped', 'reason' => 'Preferences, contact or membership changed']);

                return;
            }
            if ($a->channel === 'sms') {
                [$status,$reason,$reference] = app(BulkSmsNigeria::class)->send($to, $brand['name'].': '.$a->body);
            } else {
                $sent = Mail::raw($a->body."\n\n".config('app.url')."\n".$brand['name']."\n".($brand['support_email'] ?? ''), fn ($mail) => $mail->to($to)->subject($brand['name'].' | '.self::TOPICS[$a->topic]));
                [$status,$reason,$reference] = $sent ? ['accepted', null, null] : ['review', 'Mailer did not confirm submission', null];
            }
            if ($status === 'retry') {
                $status = $a->attempts < 3 ? 'queued' : 'failed';
                $a->due_at = now()->addMinutes($a->attempts * 5);
            }
            $a->status = $status;
            $a->reason = $reason;
            $a->provider_id = $reference;
            $a->save();
        } catch (\Throwable) {
            $a->update(['status' => 'review', 'reason' => 'Send outcome unknown. Check provider records.']);
        }
    }

    public function drain(): void
    {
        MemberAlert::whereStatus('sending')->where('updated_at', '<', now()->subMinutes(15))->update(['status' => 'review', 'reason' => 'Interrupted submission']);
        $start = microtime(true);
        foreach (MemberAlert::whereStatus('queued')->where('due_at', '<=', now())->oldest('id')->limit(50)->pluck('id') as $id) {
            if (microtime(true) - $start > 35) {
                break;
            }
            $this->process($id);
        }
    }
}
