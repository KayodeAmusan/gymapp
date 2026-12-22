<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemberAlert extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['body' => 'encrypted', 'due_at' => 'datetime'];

    protected $hidden = ['event_key', 'body', 'recipient_hash'];
}
