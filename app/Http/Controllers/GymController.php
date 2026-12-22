<?php

namespace App\Http\Controllers;

use App\Audit;
use App\Billing\Gateways;
use App\MemberMessages;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GymController extends Controller
{
    private function member($u, $id, $lock = false)
    {
        $query = Member::at($u->branch_id);
        if ($lock) {
            $query->lockForUpdate();
        }
        if ($u->role === 'member') {
            $query->whereUserId($u->id);
        }

        return $query->findOrFail($id);
    }

    private function summary(Member $m)
    {
        $latest = $m->subscriptions->first();
        $current = $m->subscriptions->first(fn ($s) => in_array($s->state, ['active', 'suspended'])) ?? $latest;

        return ['id' => $m->id, 'name' => $m->user->name, 'member_no' => $m->member_no, 'since' => $m->created_at, 'current' => $current, 'photo' => (bool) $m->photo];
    }

    public function detail(Request $r, $id)
    {
        $m = $this->member($r->user(), $id)->load(['user', 'subscriptions.plan', 'subscriptions.payments.receipt']);

        $extra = $r->user()->role === 'member' ? [] : ['visits' => (new \App\GymOverview(DB::table('branches')->find($r->user()->branch_id)))->visits($m->id)];
        return $this->summary($m) + $extra + ['email' => $m->user->email, 'phone' => $m->phone, 'email_alerts' => (bool) $m->email_alerts, 'sms_alerts' => (bool) $m->sms_opted_at, 'emergency' => $m->emergency, 'dob' => $m->dob, 'gender' => $m->gender, 'subscriptions' => $m->subscriptions];
    }

    public function overview(Request $r)
    {
        $u = $r->user();
        $b = $u->branch_id;
        $branch = DB::table('branches')->find($b);
        $plans = Plan::whereBranchId($b)->when(! $u->admin(), fn ($q) => $q->whereEnabled(true))->latest('id')->get();
        $overview = new \App\GymOverview($branch);
        $data = compact('branch', 'plans');
        $data['as_of'] = now()->toISOString();
        $data['visits'] = $overview->visits($u->role === 'member' ? $u->member->id : null);
        $data['providers'] = Gateways::options($branch);
        $data['merchant'] = config('billing.merchant');
        if ($u->role === 'member') {
            return $data + ['member' => $this->detail($r, $u->member->id)];
        }
        $members = Member::at($b);
        $subs = Subscription::whereIn('member_id', (clone $members)->select('members.id'));
        $active = (clone $subs)->whereStatus('active')->where('starts_at', '<=', now())->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->where(fn ($q) => $q->whereNull('allowed')->orWhereColumn('allowed', '>', 'used'));
        $expired = (clone $subs)->whereIn('status', ['active', 'suspended'])->where('ends_at', '<=', now())->whereNotIn('member_id', (clone $active)->select('member_id'));
        $month = now($branch->timezone)->startOfMonth()->utc();
        $data['metrics'] = ['Registered' => $members->count(), 'Active' => $active->distinct()->count('member_id'), 'Expired' => $expired->distinct()->count('member_id'), 'New this month' => (clone $members)->where('created_at', '>=', $month)->count()];
        $data['today_visits'] = DB::table('attendance')->whereBranchId($b)->whereResult('admitted')->where('occurred_at', '>=', now($branch->timezone)->startOfDay()->utc())->count();
        $data['pending'] = (clone $subs)->whereStatus('pending')->count();
        $data['recent'] = $members->with(['user', 'subscriptions.plan'])->latest('id')->limit(6)->get()->map(fn ($m) => $this->summary($m));
        if ($u->admin()) {
            $data['renewals'] = $overview->renewals();
            $data['collections'] = $overview->collections();
            $data['activity'] = DB::table('audit_logs')->join('users', 'users.id', '=', 'audit_logs.actor_id')->where('audit_logs.branch_id', $b)->whereNotIn('action', ['login', 'password.reset'])->latest('audit_logs.id')->limit(8)->get(['action', 'subject', 'users.name', 'audit_logs.created_at']);
        }

        return $data;
    }

    public function members(Request $r)
    {
        $u = $r->user();
        abort_if($u->role === 'member', 403);
        $r->validate(['q' => 'nullable|string|max:160', 'status' => 'nullable|in:pending,active,suspended,expired', 'page' => 'nullable|integer|min:1|max:100000']);
        $query = Member::at($u->branch_id)->with(['user', 'subscriptions.plan']);
        if ($q = $r->query('q')) {
            $query->where(function ($m) use ($q) {
                $m->where('member_no', 'like', $q.'%')->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%$q%")->orWhere('email_lookup', User::lookup($q)));
                if (preg_match('/^[0-9+ ()-]+$/', $q)) {
                    $m->orWhere('phone_lookup', Member::phoneKey($q));
                }
            });
        }
        if ($status = $r->query('status')) {
            $query->whereHas('subscriptions', function ($s) use ($status) {
                if ($status === 'expired') {
                    $s->whereIn('status', ['active', 'suspended'])->where('ends_at', '<=', now());
                } else {
                    $s->whereStatus($status);
                }
                if (in_array($status, ['active', 'suspended'])) {
                    $s->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->where('starts_at', '<=', now())->where(fn ($q) => $q->whereNull('allowed')->orWhereColumn('used', '<', 'allowed'));
                }
            });
        }
        if ($r->query('status') === 'expired') {
            $query->whereDoesntHave('subscriptions', fn ($q) => $q->whereStatus('active')->where('starts_at', '<=', now())->where(fn ($d) => $d->whereNull('ends_at')->orWhere('ends_at', '>', now()))->where(fn ($d) => $d->whereNull('allowed')->orWhereColumn('used', '<', 'allowed')));
        }

        return $query->latest('id')->paginate(15)->through(fn ($m) => $this->summary($m));
    }

    public function prices()
    {
        $plans = Plan::whereBranchId(1)->where('price_minor', '>', 0)
            ->where(fn ($q) => $q->whereEnabled(true)->orWhere('enquiry_only', true))
            ->orderBy('name')
            ->get(['name', 'kind', 'unit', 'duration', 'visit_limit', 'price_minor', 'currency', 'enquiry_only']);

        return response()->json(['plans' => $plans])->header('Cache-Control', 'no-store');
    }

    public function reprice(Request $r, $id)
    {
        $u = $r->user();
        abort_unless($u->admin(), 403);
        $r->validate(['price_minor' => 'required|integer|min:1|max:99999999999', 'previous_price' => 'required|integer|min:0']);

        return DB::transaction(function () use ($r, $id, $u) {
            DB::table('branches')->lockForUpdate()->find($u->branch_id);
            $p = Plan::whereBranchId($u->branch_id)->lockForUpdate()->findOrFail($id);
            abort_if((!$p->enabled && !$p->enquiry_only) || $p->price_minor !== $r->integer('previous_price'), 409, 'Plan changed. Refresh before editing.');
            $amount = $r->integer('price_minor');
            if ($amount === $p->price_minor) {
                return $p;
            }
            $old = $p->price_minor;
            $next = $p;
            // Existing orders retain their original plan, including pending checkout prices.
            if ($p->enabled || Subscription::wherePlanId($p->id)->exists()) {
                $next = $p->replicate();
                $next->original_plan_id = $p->original_plan_id ?? $p->id;
                $p->update(['enabled' => false, 'enquiry_only' => false]);
            }
            $next->price_minor = $amount;
            $next->save();
            Audit::record($u, 'plan.repriced', "plan:$next->id", ['previous_id' => $p->id, 'from' => $old, 'to' => $amount]);

            return $next;
        });
    }


    public function plan(Request $r)
    {
        $u = $r->user();
        abort_unless($u->admin(), 403);
        $data = $r->validate(['name' => 'required|string|max:100', 'kind' => 'required|in:period,visits', 'visit_limit' => 'required_if:kind,visits|nullable|integer|min:1|max:100000', 'duration' => 'exclude_unless:kind,period|required|integer|min:1|max:365', 'unit' => 'exclude_unless:kind,period|required|in:day,week,month,year', 'price_minor' => 'required|integer|min:0|max:99999999999']);

        return DB::transaction(function () use ($data, $u) {
            $branch = DB::table('branches')->lockForUpdate()->find($u->branch_id);
            abort_if(Plan::whereBranchId($branch->id)->where(fn ($q) => $q->whereEnabled(true)->orWhere('enquiry_only', true))->whereName($data['name'])->exists(), 422, 'Archive the existing plan first.');
            $plan = Plan::create($data + ['currency' => $branch->currency, 'branch_id' => $branch->id]);
            Audit::record($u, 'plan.created', "plan:$plan->id");

            return $plan->refresh();
        });
    }

    public function toggle(Request $r, $id)
    {
        $u = $r->user();
        abort_unless($u->admin(), 403);

        return DB::transaction(function () use ($u, $id) {
            $p = Plan::whereBranchId($u->branch_id)->lockForUpdate()->findOrFail($id);
            $p->update(['enabled' => false, 'enquiry_only' => false]);
            Audit::record($u, 'plan.archived', "plan:$id");

            return $p;
        });
    }

    public function subscribe(Request $r, $id)
    {
        $u = $r->user();
        $r->validate(['plan_id' => 'required|integer', 'change_kind' => 'required|in:new,renew,upgrade,downgrade', 'previous_id' => 'present|nullable|integer']);

        return DB::transaction(function () use ($r, $u, $id) {
            $m = $this->member($u, $id, true);
            $p = Plan::whereBranchId($u->branch_id)->whereEnabled(true)->lockForUpdate()->findOrFail($r->plan_id);
            $last = $m->subscriptions()->whereNotIn('status', ['cancelled', 'pending'])->first();
            abort_if($m->subscriptions()->whereStatus('pending')->exists(), 409, 'A request is already pending.');
            abort_if(($last?->id ?? 0) !== $r->integer('previous_id'), 409, 'Membership changed. Refresh before continuing.');
            $kind = $r->change_kind;
            abort_if(($last === null) !== ($kind === 'new'), 422, 'Choose a valid change type.');
            if ($last) {
                abort_if($last->state === 'suspended' || $last->state === 'scheduled', 409, 'Resolve the suspended or scheduled plan first.');
                abort_if((($last->plan->original_plan_id ?? $last->plan_id) === ($p->original_plan_id ?? $p->id)) !== ($kind === 'renew'), 422, 'Renew the same plan or select a different plan.');
            }
            $free = $p->price_minor === 0;
            abort_if($free && ! $u->admin(), 403, 'Only an administrator can grant a complimentary plan.');
            $start = null;
            $end = null;
            $allowed = $p->visit_limit;
            if ($free) {
                $start = now();
                if ($last && $last->state === 'active') {
                    if ($kind === 'renew' && $last->ends_at) {
                        $start = $last->ends_at->copy();
                    } elseif ($kind === 'renew') {
                        $allowed += $last->remaining;
                    }
                    if (! $last->ends_at || $kind !== 'renew') {
                        $last->update(['status' => 'replaced']);
                    }
                }
                if ($p->kind === 'period') {
                    $local = $start->copy()->setTimezone(DB::table('branches')->find($u->branch_id)->timezone);
                    $end = match ($p->unit) {
                        'month' => $local->addMonthsNoOverflow($p->duration),'year' => $local->addYearsNoOverflow($p->duration),'week' => $local->addWeeks($p->duration),'day' => $local->addDays($p->duration)
                    };
                    $end = $end->utc();
                }
            }
            $s = $m->subscriptions()->create(['plan_id' => $p->id, 'previous_id' => $last?->id, 'change_kind' => $kind, 'starts_at' => $start, 'ends_at' => $end, 'allowed' => $allowed, 'status' => $free ? 'active' : 'pending', 'payment_status' => $free ? 'waived' : 'pending']);
            if ($free) {
                MemberMessages::activation($m, $s);
            }
            Audit::record($u, $free ? 'subscription.granted' : 'subscription.requested', "subscription:$s->id", ['member' => $m->id, 'plan' => $p->id, 'kind' => $kind]);

            return $s->refresh();
        });
    }

    public function amend(Request $r, $id, $subscription)
    {
        $u = $r->user();
        $r->validate(['action' => 'required|in:suspend,resume,cancel,adjust', 'reason' => 'required|string|min:3|max:200', 'delta' => 'required_if:action,adjust|integer|between:-10000,10000|not_in:0']);

        return DB::transaction(function () use ($r, $u, $id, $subscription) {
            $m = $this->member($u, $id, true);
            $s = $m->subscriptions()->lockForUpdate()->findOrFail($subscription);
            abort_unless($u->admin() || ($r->action === 'cancel' && $s->status === 'pending'), 403);
            if ($r->action === 'cancel' && $s->status === 'pending') {
                abort_if($s->payments()->whereIn('status', ['pending', 'review'])->exists(), 409, 'Verify the outstanding charge first.');
            }
            $before = $s->only('allowed', 'status');
            if ($r->action === 'adjust') {
                abort_unless(in_array($s->state, ['active', 'exhausted']) && $s->allowed !== null && $s->allowed + $r->integer('delta') >= $s->used, 422, 'Invalid visit balance.');
                $s->allowed += $r->integer('delta');
            } else {
                $allowed = ['suspend' => ['active'], 'resume' => ['suspended'], 'cancel' => ['pending', 'scheduled', 'active', 'suspended']];
                abort_unless(in_array($s->state, $allowed[$r->action]), 409, 'This action is unavailable.');
                $s->status = ['cancel' => 'cancelled', 'resume' => 'active', 'suspend' => 'suspended'][$r->action];
            }
            $s->save();
            if ($r->action === 'adjust' && $r->integer('delta') < 0) {
                MemberMessages::low($m, $s);
            }
            Audit::record($u, 'subscription.'.$r->action, "subscription:$s->id", ['before' => $before, 'after' => $s->only('allowed', 'status'), 'reason' => $r->reason]);

            return $s;
        });
    }
}
