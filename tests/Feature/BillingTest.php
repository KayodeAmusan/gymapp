<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private $account;

    private $staff;

    private $order;

    private $key;

    private $response = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->key = bin2hex(random_bytes(24));
        foreach (['flutterwave', 'paystack'] as $name) {
            config(["billing.$name" => ['key' => $this->key, 'enabled' => true, 'signing' => $this->key]]);
        }
        foreach (['account' => 'member', 'staff' => 'admin'] as $prop => $role) {
            $this->$prop = User::create(['branch_id' => 1, 'name' => 'Example', 'email' => $role.'@example.org', 'role' => $role, 'password' => bin2hex(random_bytes(16))]);
        }
        $m = Member::create(['member_no' => 'TEST', 'user_id' => $this->account->id]);
        $plan = Plan::create(['branch_id' => 1, 'kind' => 'period', 'name' => 'Monthly', 'duration' => 1, 'unit' => 'month', 'price_minor' => 230050, 'currency' => 'NGN', 'visit_limit' => 9]);
        $this->order = Subscription::create(['member_id' => $m->id, 'plan_id' => $plan->id, 'payment_status' => 'pending', 'status' => 'pending', 'change_kind' => 'new', 'allowed' => 9]);
        $this->actingAs($this->account);
        Http::preventStrayRequests();
        Http::fake(function ($req) {
            if ($req->method() === 'GET') {
                return Http::response($this->response);
            }
            $ps = str_contains($req->url(), 'paystack');
            $this->assertSame($ps ? '230050' : '2300.50', $req['amount']);
            $this->assertSame('NGN', $req['currency']);

            return Http::response($ps ? ['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/example']] : ['status' => 'success', 'data' => ['link' => 'https://checkout.flutterwave.com/v3/hosted/pay/example']]);
        });
    }

    private function start($g)
    {
        $res = $this->postJson('/api/subscriptions/1/checkout', ['provider' => $g, 'amount_minor' => 1])->assertOk();
        $ref = $res['reference'];
        $ps = $g === 'paystack';
        $this->response = ['status' => $ps ? true : 'success', 'data' => ['id' => 200, ($ps ? 'reference' : 'tx_ref') => $ref, 'status' => $ps ? 'success' : 'successful', 'currency' => 'NGN', 'amount' => $ps ? 230050 : '2300.50', 'customer' => ['email' => $this->account->email]]];

        return $ref;
    }

    public function test_paystack_signed_replay_and_receipt()
    {
        $ref = $this->start('paystack');
        $this->get('/payment-return/'.$ref.'?status=success')->assertRedirect();
        $this->assertEquals('pending', $this->order->refresh()->status);
        $this->postJson('/hooks/paystack', [])->assertUnauthorized();
        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => $ref]]);
        $time = time();
        $signature = hash_hmac('sha512', $time.'.'.$body, $this->key);
        for ($i = 0; $i < 2; $i++) {
            $this->call('POST', '/hooks/paystack', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_PAYSTACK_SIGNATURE' => "t=$time,v1=whk_test:$signature"], $body)->assertOk();
        }
        $this->assertDatabaseCount('receipts', 1);
        $this->assertEquals('active', $this->order->refresh()->state);
        $this->get('/api/payments/'.$ref.'/receipt')->assertOk()->assertSee('2,300.50');
        $this->getJson('/api/payments')->assertOk()->assertJsonPath('rows.total', 1);
    }

    public function test_flutterwave_paid_and_rechecked()
    {
        $ref = $this->start('flutterwave');
        $this->postJson('/hooks/flutterwave', ['data' => ['tx_ref' => $ref]], ['verif-hash' => 'incorrect'])->assertUnauthorized();
        $this->postJson('/hooks/flutterwave', ['data' => ['tx_ref' => $ref]], ['verif-hash' => $this->key])->assertOk();
        $this->postJson('/api/payments/'.$ref.'/check')->assertOk()->assertJsonPath('status', 'paid');
        $this->assertDatabaseCount('receipts', 1);
        $this->assertEquals(9, $this->order->refresh()->remaining);
        $this->assertNotNull($this->order->ends_at);
    }

    public function test_mismatched_verification_never_activates()
    {
        $ref = $this->start('flutterwave');
        $this->response['data']['amount'] = '2300.49';
        $this->postJson('/api/payments/'.$ref.'/check')->assertJsonPath('status', 'review');
        $this->assertDatabaseCount('receipts', 0);
        $this->assertEquals('pending', $this->order->refresh()->state);
    }

    public function test_failed_retry_and_late_charge()
    {
        $ref = $this->start('paystack');
        $this->postJson('/api/subscriptions/1/checkout', ['provider' => 'flutterwave'])->assertConflict();
        $success = $this->response;
        $this->response['data']['status'] = 'failed';
        $this->postJson('/api/payments/'.$ref.'/check')->assertJsonPath('status', 'failed');
        $next = $this->start('flutterwave');
        $this->postJson('/api/payments/'.$next.'/check')->assertJsonPath('status', 'paid');
        $this->response = $success;
        $this->postJson('/api/payments/'.$ref.'/check')->assertJsonPath('status', 'review');
        $this->assertDatabaseCount('receipts', 1);
    }

    public function test_cash_refund_and_restrictions()
    {
        $data = ['confirmed' => true, 'amount_minor' => 230050, 'provider' => 'cash', 'evidence' => 'paper-01'];
        $this->postJson('/api/subscriptions/1/manual', $data)->assertForbidden();
        $this->flushSession();
        $this->actingAs($this->staff);
        $this->postJson('/api/subscriptions/1/manual', $data)->assertSuccessful();
        $this->postJson('/api/subscriptions/1/manual', $data)->assertConflict();
        $url = '/api/payments/'.Payment::first()->reference.'/refunds';
        $refund = ['amount_minor' => 200000, 'reference' => 'external-01', 'reason' => 'test reason', 'confirmed' => true];
        $this->postJson($url, $refund)->assertSuccessful();
        $this->postJson($url, $refund)->assertUnprocessable();
        $this->getJson('/api/payments')->assertOk()->assertJsonPath('totals.today', 30050);
    }

    public function test_disabled_provider_cannot_be_selected()
    {
        DB::table('branches')->update(['paystack' => false]);
        $this->postJson('/api/subscriptions/1/checkout', ['provider' => 'paystack'])->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_transfer_and_private_receipt()
    {
        $other = User::create(['name' => 'Different', 'email' => 'other@example.org', 'password' => bin2hex(random_bytes(16)), 'role' => 'member', 'branch_id' => 1]);
        Member::create(['user_id' => $other->id, 'member_no' => 'SECOND']);
        $this->actingAs($this->staff);
        $this->postJson('/api/subscriptions/1/manual', ['provider' => 'transfer', 'amount_minor' => 230050, 'confirmed' => true, 'evidence' => 'BANK-123'])->assertSuccessful();
        $ref = Payment::first()->reference;
        $this->flushSession();
        $this->actingAs($other);
        $this->getJson('/api/payments/'.$ref.'/receipt')->assertForbidden();
        $this->getJson('/api/payments')->assertJsonPath('rows.total', 0);
    }

    public function test_legacy_signature_and_wrong_currency()
    {
        $ref = $this->start('paystack');
        config(['billing.paystack.signing' => null]);
        $this->response['data']['currency'] = 'USD';
        $body = json_encode(['data' => ['reference' => $ref]]);
        $this->call('POST', '/hooks/paystack', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, $this->key)], $body)->assertOk();
        $this->assertDatabaseHas('payments', ['status' => 'review']);
        $this->assertDatabaseCount('receipts', 0);
    }

    public function test_wrong_customer()
    {
        $ref = $this->start('paystack');
        $this->response['data']['customer']['email'] = 'someoneelse@example.org';
        $this->postJson('/api/payments/'.$ref.'/check')->assertJsonPath('status', 'review');
        $this->assertDatabaseCount('receipts', 0);
    }

    public function test_provider_selection()
    {
        $this->getJson('/api/overview')->assertJsonCount(2, 'providers');
        $this->patchJson('/api/billing/options', ['flutterwave' => false, 'paystack' => true])->assertForbidden();
        $this->flushSession();
        $this->staff->update(['role' => 'super']);
        $this->actingAs($this->staff);
        $this->patchJson('/api/billing/options',['flutterwave' => false, 'paystack' => true])->assertOk();
        $this->getJson('/api/overview')->assertJsonPath('providers',['paystack']);
    }
}
