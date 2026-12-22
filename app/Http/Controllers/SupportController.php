<?php

namespace App\Http\Controllers;

use App\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class SupportController extends Controller
{
    private function visitor(Request $r): string
    {
        return hash_hmac('sha256', 'visitor:'.$r->session()->getId(), config('app.key'));
    }

    private function threads(Request $r)
    {
        $user = $r->user();
        $query = DB::table('support_threads as t')->where('t.branch_id', $user?->branch_id ?? 1);
        return match ($user?->role) {
            null => $query->whereNull('t.user_id')->where('t.guest_key', $this->visitor($r)),
            'member' => $query->where('t.user_id', $user->id),
            'receptionist' => $query->where('t.kind', 'chat'),
            'admin', 'super' => $query->whereIn('t.kind', ['feedback', 'complaint']),
            default => abort(403),
        };
    }

    private function staff(Request $r): bool
    {
        return in_array($r->user()?->role, ['receptionist', 'admin', 'super'], true);
    }

    public function index(Request $r)
    {
        $r->validate(['page' => 'integer|min:1|max:100000', 'kind' => 'nullable|in:chat,complaint,feedback',
            'status' => 'nullable|in:open,replied,resolved']);
        $presence = 'support-desk:'.($r->user()?->branch_id ?? 1);
        if ($r->user()?->role === 'receptionist') {
            Cache::put($presence, true, 20);
        }
        $threads = $this->threads($r)->leftJoin('users as u', 'u.id', '=', 't.user_id')
            ->when($r->kind, fn ($q) => $q->where('t.kind', $r->kind))
            ->when($r->status, fn ($q) => $q->where('t.status', $r->status))
            ->orderByDesc('t.updated_at')->orderByDesc('t.id')
            ->paginate(12, ['t.id','t.kind','t.status','t.updated_at','u.name']);

        return ['threads' => $threads, 'online' => Cache::has($presence)];
    }

    public function waiting(Request $r)
    {
        return ['count' => $this->threads($r)->where('t.status', $this->staff($r) ? 'open' : 'replied')->count()];
    }

    public function show(Request $r, int $id)
    {
        $r->validate(['before' => 'integer|min:1']);
        $thread = $this->threads($r)->where('t.id', $id)->firstOrFail();
        $rows = DB::table('support_messages as m')->leftJoin('users as u', 'u.id', '=', 'm.author_id')
            ->where('m.thread_id', $id)->when($r->before, fn ($q) => $q->where('m.id', '<', $r->before))
            ->latest('m.id')->limit(51)->get(['m.id', 'm.body', 'm.created_at', 'u.name', 'u.role']);
        $messages = $rows->take(50)->reverse()->values()->map(function ($row) {
            $row->body = Crypt::decryptString($row->body);
            return $row;
        });
        return ['messages' => $messages, 'more' => $rows->count() > 50, 'kind' => $thread->kind,
            'status' => $thread->status, 'id' => $id,
            'contact' => $this->staff($r) && $thread->contact ? Crypt::decryptString($thread->contact) : null];
    }

    private function postMessage(Request $r, int $id): void
    {
        DB::table('support_messages')->insert(['thread_id' => $id, 'author_id' => $r->user()?->id,
            'body' => Crypt::encryptString($r->input('body')), 'created_at' => now()]);
    }

    public function create(Request $r)
    {
        abort_if($this->staff($r), 403);
        $r->validate(['kind' => $r->user() ? 'required|in:chat,feedback,complaint' : 'required|in:chat',
            'body' => 'required|string|max:2000', 'contact' => $r->user() ? 'prohibited' : 'nullable|email|max:254',
            'adult' => $r->user() ? 'nullable' : 'accepted']);
        return DB::transaction(function () use ($r) {
            $id = DB::table('support_threads')->insertGetId([
                'branch_id' => $r->user()?->branch_id ?? 1, 'user_id' => $r->user()?->id,
                'guest_key' => $r->user() ? null : $this->visitor($r),
                'contact' => $r->filled('contact') ? Crypt::encryptString($r->contact) : null,
                'kind' => $r->kind, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->postMessage($r, $id);
            if ($r->user()) {
                Audit::record($r->user(), 'support.created', "thread:$id", ['kind' => $r->kind]);
            }
            return ['id' => $id];
        });
    }

    public function reply(Request $r, int $id)
    {
        $r->validate(['body' => 'required|string|max:2000']);
        return DB::transaction(function () use ($r, $id) {
            $thread = $this->threads($r)->where('t.id', $id)->lockForUpdate()->firstOrFail();
            abort_if($thread->status === 'resolved', 409, 'This conversation is closed. Start a new one.');
            $this->postMessage($r, $id);
            DB::table('support_threads')->whereId($id)->update([
                'status' => $this->staff($r) ? 'replied' : 'open', 'updated_at' => now(),
            ]);
            if ($r->user()) {
                Audit::record($r->user(), 'support.replied', "thread:$id", ['kind' => $thread->kind]);
            }
            return ['id' => $id];
        });
    }

    public function resolve(Request $r, int $id)
    {
        abort_unless($this->staff($r), 403);
        $r->validate(['last' => 'required|integer']);
        return DB::transaction(function () use ($r, $id) {
            $thread = $this->threads($r)->where('t.id', $id)->lockForUpdate()->firstOrFail();
            $last = DB::table('support_messages')->whereThreadId($id)->max('id');
            abort_if($thread->status !== 'replied' || $last != $r->integer('last'), 409, 'Review the latest message before resolving.');
            DB::table('support_threads')->whereId($id)->update(['status' => 'resolved', 'updated_at' => now()]);
            Audit::record($r->user(), 'support.resolved', "thread:$id", ['kind' => $thread->kind]);
            return ['id' => $id];
        });
    }
}
