<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['checkout_url', 'external_id', 'recorded_by'];

    protected $casts = ['amount_minor' => 'integer', 'checkout_url' => 'encrypted'];

    public function receipt()
    {
        return $this->hasOne(Receipt::class);
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }
}
