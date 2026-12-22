<?php

use App\Http\Controllers\AccountController as Account;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\AttendanceController as Attendance;
use App\Http\Controllers\BillingController as Billing;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\GymController as Gym;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\AuditController;
use Illuminate\Support\Facades\Route;

Route::get('/brand-images/{id}', [BrandController::class, 'image'])->where('id', '[a-f0-9-]{36}\.webp');
Route::get('/api/prices', [Gym::class, 'prices']);
Route::get('/api/branding', [BrandController::class, 'show']);
Route::view('/chat', 'portal');
Route::view('/privacy', 'privacy');
Route::view('/', 'portal')->name('login');
Route::view('/register', 'portal');
Route::view('/reset/{token}', 'portal')->name('password.reset');
Route::get('/payment-return/{ref}', fn ($ref) => redirect('/?check='.rawurlencode($ref)));
Route::post('/hooks/{provider}', [Billing::class, 'webhook'])->whereIn('provider', ['paystack', 'flutterwave'])->middleware('throttle:240,1');
Route::prefix('api')->group(function () {
    Route::middleware(['auth.session', 'throttle:120,1,support'])->prefix('support')->group(function () {
        Route::get('/', [SupportController::class, 'index']);
        Route::get('/waiting', [SupportController::class, 'waiting'])->middleware('auth');
        Route::post('/', [SupportController::class, 'create'])->middleware('throttle:5,1,threads');
        Route::get('/{id}', [SupportController::class, 'show'])->whereNumber('id');
        Route::post('/{id}/reply', [SupportController::class, 'reply'])->whereNumber('id')->middleware('throttle:24,1,replies');
        Route::post('/{id}/resolve', [SupportController::class, 'resolve'])->whereNumber('id')->middleware('auth');
    });
    Route::get('session', [Account::class, 'session']);
    Route::middleware(['guest', 'throttle:6,1'])->group(function () {
        foreach (['login', 'register', 'forgot', 'reset', 'challenge'] as $action) {
            Route::post($action, [Account::class, $action]);
        }
    });
    Route::middleware(['auth', 'auth.session', 'throttle:120,1'])->group(function () {
        Route::post('branding', [BrandController::class, 'save'])->middleware('throttle:15,1');
        Route::get('alerts', [AlertController::class, 'index']);
        Route::put('alerts', [AlertController::class, 'save']);
        Route::post('attendance/pass', [Attendance::class, 'issue'])->middleware('throttle:12,1');
        Route::post('attendance/search', [Attendance::class, 'search']);
        Route::post('attendance/check-in', [Attendance::class, 'checkin']);
        Route::get('attendance', [Attendance::class, 'history']);
        Route::patch('billing/options', [Billing::class, 'options']);
        Route::post('subscriptions/{id}/checkout', [Billing::class, 'checkout'])->middleware('throttle:10,1');
        Route::post('subscriptions/{id}/manual', [Billing::class, 'manual']);
        Route::get('payments', [Billing::class, 'history']);
        Route::post('payments/{ref}/check', [Billing::class, 'check'])->middleware('throttle:12,1');
        Route::get('payments/{ref}/receipt', [Billing::class, 'receipt']);
        Route::post('payments/{ref}/refunds', [Billing::class, 'refund']);
        Route::post('logout', [Account::class, 'logout']);
        Route::post('profile', [Account::class, 'profile']);
        Route::get('photo/{id}', [Account::class, 'photo']);
        Route::get('audit', [AuditController::class, 'index']);
        Route::get('overview', [Gym::class, 'overview']);
        Route::get('members', [Gym::class, 'members']);
        Route::get('members/{id}', [Gym::class, 'detail']);
        Route::post('members', [Account::class, 'walkin'])->middleware('throttle:20,1');
        Route::post('plans', [Gym::class, 'plan']);
        Route::patch('plans/{id}/price', [Gym::class, 'reprice']);
        Route::patch('plans/{id}', [Gym::class, 'toggle']);
        Route::post('members/{id}/subscriptions', [Gym::class, 'subscribe']);
        Route::patch('members/{id}/subscriptions/{subscription}', [Gym::class, 'amend']);
        Route::get('staff', [Account::class, 'staff']);
        Route::post('staff', [Account::class, 'invite']);
        Route::patch('staff/{id}', [Account::class, 'access']);
    });
});
