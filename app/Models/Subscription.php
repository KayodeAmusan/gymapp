<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'allowed' => 'integer', 'used' => 'integer'];

    protected $appends = ['state', 'remaining'];

    public function payments()
    {
        return $this->hasMany(Payment::class)->orderByDesc('id');
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function getRemainingAttribute()
    {
        return is_null($this->allowed) ? null : max(0, $this->allowed - $this->used);
    }

    public function getStateAttribute()
    {
        if (! in_array($this->status, ['active', 'suspended'])) {
            return $this->status;
        }
        if ($this->ends_at && $this->ends_at->lte(now())) {
            return 'expired';
        }
        if ($this->remaining === 0) {
            return 'exhausted';
        }
        if ($this->starts_at?->isFuture()) {
            return 'scheduled';
        }

        return $this->status;
    }
}
