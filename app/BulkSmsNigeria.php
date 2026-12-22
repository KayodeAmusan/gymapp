<?php

namespace App;

use Illuminate\Support\Facades\Http;

class BulkSmsNigeria
{
    public static function ready(): bool
    {
        return config('alerts.sms') && filled(config('alerts.token')) && preg_match('/^(?=.*[a-z])[a-z0-9 ]{1,11}$/iD', (string) config('alerts.sender')) && in_array(config('alerts.gateway'), ['direct-refund', 'corporate', 'direct-corporate'], true);
    }

    public static function number(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if (preg_match('/^0[789]\d{9}$/D', $digits)) {
            $digits = '234'.substr($digits, 1);
        }

        return preg_match('/^234[789]\d{9}$/D', $digits) ? $digits : null;
    }

    public function send(string $number, string $body): array
    {
        if (! self::ready() || $number !== self::number($number)) {
            return ['failed', 'Invalid SMS settings or number', null];
        }
        $response = Http::acceptJson()->asJson()->withToken(config('alerts.token'))->withoutRedirecting()->connectTimeout(3)->timeout(9)
            ->post('https://www.bulksmsnigeria.com/api/v2/sms', ['from' => config('alerts.sender'), 'to' => $number, 'body' => $body, 'gateway' => config('alerts.gateway')]);
        $id = $response->json('data.message_id');
        if ($response->json('skipped_recipients') || $response->json('data.skipped_recipients')) {
            return ['failed', 'Recipient skipped', null];
        }
        if ($response->successful() && $response->json('status') === 'success' && is_string($id) && preg_match('/^[a-zA-Z0-9_-]{1,120}$/D', $id)) {
            return ['accepted', null, $id];
        }
        if ($response->status() === 429) {
            return ['retry', 'Provider rate limit', null];
        }
        if ($response->clientError() || $response->json('status') === 'error') {
            return ['failed', 'Provider rejected request ('.$response->status().')', null];
        }

        return ['review', 'Unconfirmed provider response', null];
    }
}
