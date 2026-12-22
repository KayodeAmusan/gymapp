<?php

namespace App;

use Illuminate\Support\Facades\DB;

class Brand
{
    public const DEFAULTS = [
        'name' => 'Soho24 Gym', 'tagline' => "Make every\nvisit count.", 'portal_label' => 'Member portal', 'welcome' => 'Welcome back', 'intro' => 'Sign in to manage your gym membership.',
        'join' => 'Join the gym', 'join_intro' => 'Create your account, then select a membership.',
        'footer' => 'Powered by Auracle Innovation Limited', 'receipt_note' => 'Thank you for being a member.',
        'support_email' => null, 'phone' => null, 'address' => null, 'website' => null,
        'accent' => '#ff6034', 'secondary' => '#ff9b62', 'sidebar' => '#171916', 'background' => '#f5f5f1', 'surface' => '#ffffff', 'text' => '#191b19', 'link' => '#ad3814',
        'font' => 'system', 'radius' => 'soft', 'pattern' => 'track', 'logo_only' => false, 'logo' => null, 'favicon' => null, 'cover' => null,
    ];

    public const FILES = ['logo', 'favicon', 'cover'];

    public static function current(bool $lock = false): array
    {
        $q = DB::table('branding')->whereId(1);
        $row = ($lock ? $q->lockForUpdate() : $q)->first();

        return array_replace(self::DEFAULTS, json_decode($row->settings, true), ['revision' => $row->revision]);
    }

    public static function receipt(): array
    {
        return array_intersect_key(self::current(), array_flip(['name', 'accent', 'receipt_note', 'address', 'phone', 'support_email', 'website']));
    }
}
