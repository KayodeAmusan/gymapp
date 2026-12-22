<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['phone' => 'encrypted', 'emergency' => 'encrypted', 'gender' => 'encrypted', 'dob' => 'encrypted'];

    protected $hidden = ['phone_lookup'];

    public static function phoneKey(string $number): string
    {
        $digits = preg_replace('/\D/', '', $number);
        if (config('gym.currency') === 'NGN' && strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = '234'.substr($digits, 1);
        }

        return hash_hmac('sha256', 'phone:'.$digits, config('app.key'));
    }

    protected static function booted(): void
    {
        static::saving(function ($member) {
            if ($member->isDirty('phone')) {
                $member->phone_lookup = $member->phone ? self::phoneKey($member->phone) : null;
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class)->latest('id');
    }

    public function scopeAt($query, $branch)
    {
        return $query->whereHas('user', fn ($q) => $q->where('branch_id', $branch));
    }
}
