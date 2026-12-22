<?php

namespace App\Billing;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class Gateways
{
    public const ONLINE = ['paystack', 'flutterwave'];

    public static function configured($name): bool
    {
        return in_array($name, self::ONLINE, true) && config("billing.$name.enabled") && filled(config("billing.$name.key")) && ($name === 'paystack' || filled(config('billing.flutterwave.signing')));
    }

    public static function options($branch): array
    {
        return array_values(array_filter(self::ONLINE, fn ($g) => $branch->$g && self::configured($g)));
    }

    private function client($g)
    {
        $key = config("billing.$g.key");
        if (! filled($key)) {
            throw new RuntimeException('Provider credentials unavailable.');
        }

        return Http::withToken($key)->acceptJson()->asJson()->connectTimeout(4)->timeout(10)->withoutRedirecting();
    }

    public function start(Payment $payment, string $email): string
    {
        $g = $payment->provider;
        $callback = rtrim(config('app.url'), '/').'/payment-return/'.$payment->reference;
        $ps = $g === 'paystack';
        $response = $ps ? $this->client($g)->post('https://api.paystack.co/transaction/initialize', [
            'email' => $email, 'reference' => $payment->reference, 'amount' => (string) $payment->amount_minor, 'currency' => $payment->currency, 'callback_url' => $callback,
        ]) : $this->client($g)->post('https://api.flutterwave.com/v3/payments', [
            'customer' => ['email' => $email], 'tx_ref' => $payment->reference, 'amount' => number_format($payment->amount_minor / 100, 2, '.', ''), 'currency' => $payment->currency, 'redirect_url' => $callback]);
        $url = $response->json($ps ? 'data.authorization_url' : 'data.link');
        $hosts = $ps ? ['checkout.paystack.com'] : ['checkout.flutterwave.com'];
        if (!$ps && str_starts_with((string) config('billing.flutterwave.key'), 'FLWSECK_TEST-')) {
            $hosts[] = 'checkout-v2.dev-flutterwave.com';
        }
        if (! $response->successful() || $response->json('status') !== ($ps ? true : 'success') || ! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https' || !in_array(parse_url($url, PHP_URL_HOST), $hosts, true) || parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_PORT) !== null) {
            throw new RuntimeException('Invalid checkout response.');
        }

        return $url;
    }

    public function verify(Payment $p, string $email): array
    {
        $ps = $p->provider === 'paystack';
        $client = $this->client($p->provider);
        $res = $ps ? $client->get('https://api.paystack.co/transaction/verify/'.$p->reference) : $client->get('https://api.flutterwave.com/v3/transactions/verify_by_reference', ['tx_ref' => $p->reference]);
        if (! $res->successful() || $res->json('status') !== ($ps ? true : 'success')) {
            throw new RuntimeException('Verification temporarily unavailable.');
        }
        $d = $res->json('data');
        $status = $d['status'] ?? '';
        if ($status !== ($ps ? 'success' : 'successful')) {
            return [in_array($status, ['failed', 'abandoned', 'cancelled'], true) ? 'failed' : 'pending', null];
        }
        $value = (string) ($d['amount'] ?? '');
        $amount = $ps && ctype_digit($value) ? (int) $value : null;
        if (! $ps && preg_match('/^([0-9]{1,12})(?:[.]([0-9]{1,2}))?$/D', $value, $m)) {
            $amount = (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
        }
        $id = (string) ($d['id'] ?? '');
        if (($d[$ps ? 'reference' : 'tx_ref'] ?? null) !== $p->reference || $amount !== $p->amount_minor || ($d['currency'] ?? null) !== $p->currency || mb_strtolower(trim((string) data_get($d, 'customer.email'))) !== mb_strtolower(trim($email)) || ! ctype_digit($id) || strlen($id) > 40) {
            return ['review', null];
        }

        return ['verified', $id];
    }

    public function authentic(Request $r, string $g): bool
    {
        if (! in_array($g, self::ONLINE, true)) {
            return false;
        }
        $secret = (string) config("billing.$g.signing");
        if ($g === 'flutterwave') {
            return $secret !== '' && hash_equals($secret, (string) $r->header('verif-hash'));
        }
        if ($secret === '') {
            $key = (string) config('billing.paystack.key');

            return $key !== '' && hash_equals(hash_hmac('sha512', $r->getContent(), $key), (string) $r->header('x-paystack-signature'));
        }
        $parts = explode(',', (string) $r->header('Paystack-Signature'));
        $timestamp = null;
        $sigs = [];
        foreach ($parts as $part) {
            if (preg_match('/^t=([0-9]{10})$/D', trim($part), $m)) {
                $timestamp = $m[1];
            }
            if (preg_match('/^v1=[^:]+:([0-9a-f]{128})$/D', trim($part), $m)) {
                $sigs[] = $m[1];
            }
        }
        if (! $timestamp || abs(time() - (int) $timestamp) > 300) {
            return false;
        }
        $expected = hash_hmac('sha512', $timestamp.'.'.$r->getContent(), $secret);
        foreach ($sigs as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }
}
