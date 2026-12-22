<?php

namespace App\Billing;

use App\Brand;
use App\MemberMessages;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Settlement
{
    public static function create(Subscription $s, $user, $provider, $external = null): Payment
    {
        return Payment::create(['subscription_id' => $s->id, 'branch_id' => $user->branch_id, 'merchant' => config('billing.merchant'), 'reference' => 'AU-'.Str::uuid(), 'provider' => $provider, 'external_id' => $external, 'amount_minor' => $s->plan->price_minor, 'currency' => $s->plan->currency, 'status' => 'pending', 'recorded_by' => $user->id]);
    }

    public function verify(Payment $p): Payment
    {
        if (! in_array($p->provider, Gateways::ONLINE, true) || in_array($p->status, ['paid', 'review'], true)) {
            return $p;
        }
        $p->update(['checked_at' => now()]);
        $member = Member::findOrFail($p->subscription->member_id);
        [$status,$external] = app(Gateways::class)->verify($p, $member->user->email);

        return DB::transaction(function () use ($member, $p, $status, $external) {
            $m = Member::lockForUpdate()->findOrFail($member->id);
            $s = $m->subscriptions()->lockForUpdate()->findOrFail($p->subscription_id);
            $locked = Payment::lockForUpdate()->findOrFail($p->id);
            if (in_array($locked->status, ['paid', 'review'], true)) {
                return $locked;
            }
            if ($status === 'verified') {
                return $this->activate($locked, $m, $s, $external);
            }
            if ($status === 'review') {
                return $this->review($locked, 'Verification mismatch');
            }
            if ($status === 'failed') {
                $locked->update(['status' => 'failed']);
            }

            return $locked;
        }, 3);
    }

    private function review(Payment $p, string $reason)
    {
        $p->update(['status' => 'review', 'reason' => $reason]);

        return $p;
    }

    // Call only inside a transaction after locking member, subscription and payment.
    public function activate(Payment $p, Member $m, Subscription $s, string $external): Payment
    {
        if (Payment::whereProvider($p->provider)->whereExternalId($external)->whereKeyNot($p->id)->exists()) {
            return $this->review($p, 'Transaction already recorded');
        }
        $p->external_id = $external;
        $plan = $s->plan;
        if ($s->status !== 'pending' || $s->payment_status !== 'pending' || $plan->price_minor !== $p->amount_minor || $plan->currency !== $p->currency || $plan->branch_id != $p->branch_id || $m->user->branch_id != $p->branch_id) {
            return $this->review($p, 'Duplicate, cancelled or changed order');
        }
        $prior = $m->subscriptions()->whereNotIn('status', ['cancelled', 'pending'])->lockForUpdate()->first();
        if ($prior?->id != $s->previous_id || in_array($prior?->state, ['suspended', 'scheduled'], true)) {
            return $this->review($p, 'Subscription changed before settlement');
        }
        $s->starts_at = now();
        if ($prior?->state === 'active') {
            if ($s->change_kind === 'renew' && $prior->ends_at) {
                $s->starts_at = $prior->ends_at;
            } else {
                if ($s->change_kind === 'renew') {
                    $s->allowed += $prior->remaining;
                }
                $prior->update(['status' => 'replaced']);
            }
        }
        if ($plan->kind === 'period') {
            $local = $s->starts_at->copy()->setTimezone(DB::table('branches')->find($p->branch_id)->timezone);
            $s->ends_at = (match ($plan->unit) {
                'month' => $local->addMonthsNoOverflow($plan->duration),'year' => $local->addYearsNoOverflow($plan->duration),'day' => $local->addDays($plan->duration),'week' => $local->addWeeks($plan->duration)
            })->utc();
        }
        $s->status = 'active';
        $s->payment_status = 'paid';
        $s->save();
        $p->status = 'paid';
        $p->save();
        MemberMessages::enqueue($m, 'payment', 'Payment received: '.$p->currency.' '.number_format($p->amount_minor / 100, 2, '.', ',').'. Download your receipt from Payments in the member portal.', $s);
        MemberMessages::activation($m, $s);
        Receipt::create(['subscription_id' => $s->id, 'payment_id' => $p->id, 'number' => 'RC-'.strtoupper(bin2hex(random_bytes(8))), 'issued_at' => now(), 'snapshot' => ['brand' => Brand::receipt(), 'name' => $m->user->name, 'member' => $m->member_no, 'plan' => $plan->name, 'starts' => $s->starts_at->toIso8601String(), 'ends' => $s->ends_at?->toIso8601String()]]);
        DB::table('audit_logs')->insert(['actor_id' => in_array($p->provider, Gateways::ONLINE, true) ? null : $p->recorded_by, 'branch_id' => $p->branch_id, 'action' => 'payment.settled', 'subject' => 'payment:'.$p->id, 'details' => json_encode(['provider' => $p->provider, 'reference' => $p->reference]), 'created_at' => now()]);

        return $p;
    }
}
