<?php

namespace App\Providers;

use App\Brand;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        ResetPassword::toMailUsing(function ($user, $token) {
            $brand = Brand::current();
            $url = rtrim(config('app.url'), '/').'/reset/'.$token;

            return (new MailMessage)
                ->subject($brand['name'].' | Set your password')
                ->action('Set password', $url)
                ->view('access-mail', compact('url', 'brand'));
        });
        ResetPassword::createUrlUsing(fn ($user, $token) => rtrim(config('app.url'), '/').'/reset/'.$token);
    }
}
