<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PortalSession
{
    public function handle(Request $r, Closure $next)
    {
        if ($r->user() && ! $r->user()->enabled) {
            Auth::logout();
            $r->session()->invalidate();
            $r->session()->regenerateToken();
            abort(401);
        }
        $response = $next($r);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');

        return $response;
    }
}
