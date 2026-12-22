<?php

namespace App;

use Illuminate\Support\Facades\DB;

class Audit
{
    public static function record($actor, string $action, string $subject, array $details = []): void
    {
        DB::table('audit_logs')->insert(['actor_id' => $actor->id, 'branch_id' => $actor->branch_id, 'action' => $action, 'subject' => $subject, 'details' => json_encode($details, JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }
}
