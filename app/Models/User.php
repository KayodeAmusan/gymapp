<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $attributes = ['enabled' => true];

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token', 'email_lookup'];

    protected $casts = ['email' => 'encrypted', 'password' => 'hashed', 'enabled' => 'boolean'];

    public static function lookup(string $email): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($email)), config('app.key'));
    }

    protected static function booted(): void
    {
        static::saving(function ($u) {
            if ($u->isDirty('email')) {
                $u->email_lookup = self::lookup($u->email);
            }
        });
    }

    public function getEmailForPasswordReset(): string
    {
        return $this->email_lookup;
    }

    public function member()
    {
        return $this->hasOne(Member::class);
    }

    public function admin(): bool
    {
        return in_array($this->role, ['admin', 'super'], true);
    }
}
