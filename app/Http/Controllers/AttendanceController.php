<?php

namespace App\Http\Controllers;

use App\MemberMessages;
use App\Models\Member;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    private function desk(Request $r)
    {
        $actor = $r->user();
        abort_unless(in_array($actor->role, ['super', 'admin', 'receptionist'], true), 403);

        return $actor;
    }

    public function issue(Request $r)
    {
        $user = $r->user();
        abort_unless($user->role === 'member', 403);

        return DB::transaction(function () use ($user) {
            $m = $user->member()->lockForUpdate()->firstOrFail();
            $token = 'AU1-'.bin2hex(random_bytes(24));
            $expires = now()->addSeconds(60);
            DB::table('visit_passes')->updateOrInsert(['member_id' => $m->id], ['digest' => hash('sha256', $token), 'expires_at' => $expires, 'used_at' => null]);

            return ['code' => $token, 'expires_at' => $expires->toIso8601String(), 'seconds' => 60];
        });
    }

    public function search(Request $r)
    {
        $u = $this->desk($r);
        $q = $r->validate(['query' => 'required|string|min:2|max:160'])['query'];
        $list = Member::at($u->branch_id)->with(['user', 'subscriptions.plan'])->where(function ($m) use ($q) {
            $plain = str_replace(['%', '_'], ['', ''], $q);
            abort_if(mb_strlen($plain) < 2, 422, 'Enter at least two letters or numbers.');
            $m->where('member_no', 'like', $plain.'%')->orWhereHas('user', fn ($usr) => $usr->where('name', 'like', '%'.$plain.'%'));
            if (preg_match('/^[0-9+ ()-]+$/', $q) && strlen(preg_replace('/\D/', '', $q)) >= 7) {
                $m->orWhere('phone_lookup', Member::phoneKey($q));
            }
        })->limit(15)->get();

        return $list->map(function ($m) {
            $sub = $m->subscriptions->first(fn ($s) => in_array($s->state, ['active', 'suspended'], true)) ?? $m->subscriptions->first();

            return ['id' => $m->id, 'name' => $m->user->name, 'member_no' => $m->member_no, 'photo' => (bool) $m->photo, 'status' => $sub?->state, 'plan' => $sub?->plan->name, 'remaining' => $sub?->remaining];
        });
    }

    private function replay($request, $fingerprint, $u)
    {
        $row = DB::table('attendance')->whereRequestId($request)->first();
        if (! $row) {
            return null;
        }
        abort_unless($row->staff_id == $u->id && $row->branch_id == $u->branch_id && hash_equals($row->fingerprint, $fingerprint), 409, 'This request was already used.');

        return $this->output($row, true);
    }

    private function output($row, $replayed = false)
    {
        $member = $row->member_id ? Member::at($row->branch_id)->find($row->member_id) : null;

        return ['id' => $row->id, 'result' => $row->result, 'remaining' => $row->remaining, 'name' => $member?->user->name, 'member_no' => $member?->member_no, 'replayed' => $replayed];
    }

    public function checkin(Request $r)
    {
        $u = $this->desk($r);
        $d = $r->validate(['request_id' => 'required|uuid', 'method' => 'required|in:manual,qr', 'member_id' => 'required_if:method,manual|prohibited_if:method,qr|integer|min:1', 'code' => 'required_if:method,qr|prohibited_if:method,manual|string|max:256']);
        $qr = $d['method'] === 'qr';
        $request = strtolower($d['request_id']);
        $key = hash('sha256', $qr ? $d['code'] : (string) $d['member_id']);
        $fingerprint = hash('sha256', $d['method'].$key);
        if ($prior = $this->replay($request, $fingerprint, $u)) {
            return $prior;
        }
        try {
            return DB::transaction(function () use ($u, $key, $qr, $request, $fingerprint, $d) {
                $memberId = $qr ? DB::table('visit_passes')->whereDigest($key)->value('member_id') : $d['member_id'];
                // Serialize both methods on the same row used for renewals and adjustments.
                $m = $memberId ? Member::at($u->branch_id)->lockForUpdate()->find($memberId) : null;
                $at = now();
                $reason = $m ? null : ($qr ? 'invalid_code' : 'unknown_member');
                if ($qr && $m) {
                    $pass = DB::table('visit_passes')->whereMemberId($m->id)->whereDigest($key)->lockForUpdate()->first();
                    if (! $pass) {
                        $reason = 'invalid_code';
                    } elseif ($pass->used_at) {
                        $reason = 'used_code';
                    } elseif ($pass->expires_at <= $at->toDateTimeString()) {
                        $reason = 'expired_code';
                    } else {
                        DB::table('visit_passes')->whereId($pass->id)->update(['used_at' => $at]);
                    }
                    if ($reason) {
                        $m = null;
                    }
                }
                $sub = null;
                if (! $reason) {
                    $subs = $m->subscriptions()->lockForUpdate()->get();
                    $sub = $subs->first(fn ($s) => in_array($s->state, ['active', 'suspended'], true)) ?? $subs->first();
                    if (! $m->user->enabled) {
                        $reason = 'disabled';
                    } elseif (DB::table('attendance')->whereMemberId($m->id)->whereResult('admitted')->where('occurred_at', '>', $at->copy()->subSeconds(config('gym.duplicate_seconds'))->format('Y-m-d H:i:s.u'))->lockForUpdate()->first()) {
                        $reason = 'duplicate';
                    } elseif (! $sub) {
                        $reason = 'no_plan';
                    } elseif ($sub->state !== 'active') {
                        $reason = $sub->state;
                    } elseif (! $sub->starts_at || ! in_array($sub->payment_status, ['paid', 'waived'], true)) {
                        $reason = 'unpaid';
                    } else {
                        $changed = DB::table('subscriptions')->whereId($sub->id)->whereStatus('active')->where(fn ($q) => $q->whereNull('allowed')->orWhereColumn('used', '<', 'allowed'))->increment('used', 1, ['updated_at' => $at]);
                        abort_unless($changed === 1, 409, 'Balance changed. Check the member record.');
                        $sub->used++;
                        MemberMessages::low($m, $sub);
                        $reason = 'admitted';
                    }
                }
                $record = ['request_id' => $request, 'fingerprint' => $fingerprint, 'method' => $d['method'], 'staff_id' => $u->id, 'branch_id' => $u->branch_id, 'member_id' => $m?->id, 'subscription_id' => $sub?->id, 'result' => $reason, 'remaining' => $sub?->remaining, 'occurred_at' => $at->format('Y-m-d H:i:s.u')];
                $record['id'] = DB::table('attendance')->insertGetId($record);

                return $this->output((object) $record);
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            return $this->replay($request, $fingerprint, $u) ?? throw $e;
        }
    }

    public function history(Request $r)
    {
        $u = $r->user();
        $r->validate(['date' => 'nullable|date_format:Y-m-d', 'result' => 'nullable|in:admitted,declined', 'page' => 'nullable|integer|min:1|max:100000']);
        $zone = DB::table('branches')->find($u->branch_id)->timezone;
        $query = DB::table('attendance as a')->where('a.branch_id', $u->branch_id);
        if ($u->role === 'member') {
            $query->where('a.member_id', $u->member->id);
        }
        $start = now($zone)->startOfDay();
        $today = (clone $query)->where('a.occurred_at', '>=', $start->copy()->utc());
        $visits = (clone $today)->where('a.result', 'admitted')->count();
        $declined = $today->where('a.result', '!=', 'admitted')->count();
        if ($r->query('date')) {
            $day = CarbonImmutable::parse($r->query('date'), $zone)->startOfDay();
            $query->where('a.occurred_at', '>=', $day->utc())->where('a.occurred_at', '<', $day->addDay()->utc());
        }
        if ($r->query('result')) {
            $query->where('a.result', $r->query('result') === 'admitted' ? '=' : '!=', 'admitted');
        }
        $rows = $query->leftJoin('members as m', 'm.id', '=', 'a.member_id')->leftJoin('users as u', 'u.id', '=', 'm.user_id')->leftJoin('subscriptions as s', 's.id', '=', 'a.subscription_id')->leftJoin('plans as p', 'p.id', '=', 's.plan_id')
            ->select('a.id', 'a.method', 'a.occurred_at', 'a.result', 'a.remaining', 'm.member_no', 'u.name', 'p.name as plan')->latest('a.occurred_at')->latest('a.id')->paginate(20);

        return compact('zone', 'visits', 'declined', 'rows');
    }
}
