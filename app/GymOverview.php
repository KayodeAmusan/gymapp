<?php

namespace App;

use App\Models\Member;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class GymOverview
{
    public function __construct(private object $branch) {}

    public function visits(?int $member = null): array
    {
        $today = CarbonImmutable::now($this->branch->timezone)->startOfDay();
        $base = DB::table('attendance')->where('attendance.branch_id', $this->branch->id)
            ->when($member, fn ($q) => $q->whereMemberId($member));
        $admitted = (clone $base)->whereResult('admitted');
        $days = [];
        for ($i = 29; $i >= 0; $i--) {
            $days[$today->subDays($i)->toDateString()] = 0;
        }
        foreach ((clone $admitted)->where('occurred_at', '>=', $today->subDays(29)->utc())->pluck('occurred_at') as $time) {
            $date = CarbonImmutable::parse($time, 'UTC')->tz($this->branch->timezone)->toDateString();
            if (isset($days[$date])) {
                $days[$date]++;
            }
        }
        $recent = (clone $base)->leftJoin('members', 'members.id', '=', 'attendance.member_id')
            ->leftJoin('users', 'users.id', '=', 'members.user_id')
            ->latest('occurred_at')->latest('attendance.id')->limit(4)
            ->get(['occurred_at','method','result','users.name']);
        return [
            'days' => $days,
            'last' => $admitted->max('occurred_at'),
            'recent' => $recent,
            'declined' => $base->where('occurred_at', '>=', $today->utc())->where('result', '!=', 'admitted')->count(),
        ];
    }

    public function renewals()
    {
        // Select the latest entitlement before filtering out passes and future terms.
        // An unpaid request alone never extends access.
        $latest = Subscription::whereIn('member_id', Member::at($this->branch->id)->select('members.id'))
            ->whereIn('status', ['active', 'suspended'])->groupBy('member_id')->selectRaw('MAX(id)');
        return DB::table('subscriptions as s')
            ->join('members as m', 'm.id', '=', 's.member_id')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->join('plans as p', 'p.id', '=', 's.plan_id')
            ->whereIn('s.id', $latest)->where('s.status', 'active')
            ->where('s.starts_at', '<=', now())->whereNotNull('s.ends_at')
            ->where('u.enabled', true)->orderBy('s.ends_at')
            ->select(['m.id','m.member_no','u.name','p.name as plan','s.ends_at'])
            ->selectSub(DB::table('subscriptions as request')->selectRaw('count(*)')
                ->whereColumn('request.member_id', 'm.id')->where('request.status', 'pending'), 'pending')
            ->get();
    }

    public function collections(): array
    {
        $base = Payment::whereBranchId($this->branch->id);
        $now = CarbonImmutable::now($this->branch->timezone);
        $totals = [];
        foreach (['today' => $now->startOfDay()->utc(), 'month' => $now->startOfMonth()->utc()] as $period => $start) {
            $gross = (clone $base)->whereHas('receipt', fn ($q) => $q->where('issued_at', '>=', $start))->sum('amount_minor');
            $refund = Refund::whereIn('payment_id', (clone $base)->select('id'))->where('created_at', '>=', $start)->sum('amount_minor');
            $totals[$period] = $gross - $refund;
        }
        return $totals;
    }
}
