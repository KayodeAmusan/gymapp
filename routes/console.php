<?php

use App\Audit;
use App\Billing\Gateways;
use App\Jobs\VerifyCharge;
use App\MemberMessages;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

Artisan::command('auracle:owner', function () {
    $data = ['name' => $this->ask('Full name'), 'email' => $this->ask('Email'), 'password' => $this->secret('Password (12–72 characters)'), 'password_confirmation' => $this->secret('Repeat password')];
    Validator::make($data, ['name' => 'required|max:160', 'email' => 'required|email|max:254', 'password' => 'required|min:12|max:72|confirmed'])->validate();
    if (User::whereRole('super')->exists() || User::whereEmailLookup(User::lookup($data['email']))->exists()) {
        return $this->error('Owner or email already exists.');
    }
    unset($data['password_confirmation']);
    $u = User::create($data + ['role' => 'super', 'branch_id' => 1]);
    Audit::record($u, 'owner.initialised', "user:$u->id");
    $this->info('Owner created.');
});

Schedule::call(function () {
    Payment::whereIn('provider', Gateways::ONLINE)->whereStatus('pending')
        ->where(fn ($q) => $q->whereNull('checked_at')->orWhere('checked_at', '<', now()->subMinutes(10)))
        ->orderBy('checked_at')->limit(30)->pluck('id')->each(fn ($id) => VerifyCharge::dispatch($id));
})->name('reconcile-online-payments')->everyFiveMinutes()->withoutOverlapping(10);

Artisan::command('auracle:reminders', function () {
    MemberMessages::reminders();
});
Artisan::command('auracle:send-alerts', function () {
    app(MemberMessages::class)->drain();
});
Schedule::command('auracle:reminders')->hourly()->withoutOverlapping(30);
Schedule::command('auracle:send-alerts')->everyMinute()->withoutOverlapping(10);
