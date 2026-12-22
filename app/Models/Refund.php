<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Refund extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['reason', 'recorded_by'];

    protected $casts = ['reason' => 'encrypted'];
}
