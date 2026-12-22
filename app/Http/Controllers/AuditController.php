<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditController extends Controller
{
    public function index(Request $r)
    {
        abort_unless($r->user()->admin(), 403);
        $r->validate(['actor' => 'nullable|integer|min:1', 'action' => 'nullable|string|max:80',
            'date' => 'nullable|date_format:Y-m-d', 'page' => 'integer|min:1|max:100000']);
        $branch = $r->user()->branch_id;
        $zone = DB::table('branches')->find($branch)->timezone;
        $events = DB::table('audit_logs')->where('branch_id', $branch)
            ->select('id', 'actor_id', 'action', 'subject', 'created_at', 'details');
        // Include historical check-ins without duplicating the attendance ledger.
        $visits = DB::table('attendance')->where('branch_id', $branch)
            ->selectRaw("id, staff_id as actor_id, 'attendance' as action, result as subject, occurred_at as created_at, null as details");
        $rows = DB::query()->fromSub($events->unionAll($visits), 'e')
            ->leftJoin('users as u', 'u.id', '=', 'e.actor_id')
            ->when($r->actor, fn ($q) => $q->where('e.actor_id', $r->actor))
            ->when($r->action, fn ($q) => $q->where('e.action', $r->action))
            ->when($r->date, function ($q) use ($r, $zone) {
                $day = CarbonImmutable::parse($r->date, $zone)->startOfDay();
                $q->where('e.created_at', '>=', $day->utc())->where('e.created_at', '<', $day->addDay()->utc());
            })
            ->orderByDesc('e.created_at')->orderByDesc('e.id')->orderBy('e.action')
            ->paginate(25, ['e.*','u.name','u.role'])->through(function ($event) {
                $event->details = array_intersect_key(json_decode($event->details ?? '{}', true) ?: [],
                    array_flip(['kind','from','to','enabled','member','plan','provider','refund','revision']));
                return $event;
            });
        return [
            'rows' => $rows, 'zone' => $zone,
            'staff' => DB::table('users')->whereBranchId($branch)->where('role', '!=', 'member')->orderBy('name')->get(['id','name']),
            'actions' => DB::table('audit_logs')->whereBranchId($branch)->distinct()->orderBy('action')->pluck('action')->push('attendance'),
        ];
    }
}
