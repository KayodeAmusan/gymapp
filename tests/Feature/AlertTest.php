<?php

namespace Tests\Feature;

use App\BulkSmsNigeria;
use App\MemberMessages;
use App\Models\Member;
use App\Models\MemberAlert;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class AlertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['alerts.sms' => true, 'alerts.email' => true, 'alerts.sender' => 'Auracle', 'alerts.token' => bin2hex(random_bytes(24)), 'alerts.gateway' => 'direct-refund', 'mail.default' => 'array']);
        Http::preventStrayRequests();
    }

    private function signup($consent = true)
    {
        $pw = bin2hex(random_bytes(16));
        $this->postJson('/api/register', ['adult'=>true, 'privacy_seen'=>true, 'email_alerts'=>true, 'email' => 'member@example.org', 'password' => $pw, 'password_confirmation' => $pw, 'phone' => '0801 222 3333', 'name' => 'Example', 'emergency' => 'Test 12345678', 'sms_alerts' => $consent])->assertOk();

        return Member::first();
    }

    private function staff()
    {
        $this->flushSession();
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'staff@example.org', 'role' => 'admin', 'branch_id' => 1, 'password' => bin2hex(random_bytes(16))]));
    }

    private function subscription($m)
    {
        $p = Plan::create(['name' => 'Test', 'branch_id' => 1, 'price_minor' => 50000, 'currency' => 'NGN', 'kind' => 'period', 'duration' => 1, 'unit' => 'month', 'visit_limit' => 3]);

        return Subscription::create(['member_id' => $m->id, 'plan_id' => $p->id, 'payment_status' => 'paid', 'status' => 'active', 'allowed' => 3, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(2), 'change_kind' => 'new'])->refresh();
    }

    public function test_welcome_channels_and_api_contract()
    {
        Http::fake(['www.bulksmsnigeria.com/api/v2/sms' => Http::response(['status' => 'success', 'data' => ['message_id' => 'test-01']])]);
        $m = $this->signup();
        MemberMessages::enqueue($m, 'welcome', 'Duplicate');
        $this->assertDatabaseCount('member_alerts', 2);
        $this->artisan('auracle:send-alerts')->assertSuccessful();
        app(MemberMessages::class)->drain();
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r->url() === 'https://www.bulksmsnigeria.com/api/v2/sms' && $r->method() === 'POST' && $r->hasHeader('Authorization', 'Bearer '.config('alerts.token')) && $r['from'] === 'Auracle' && $r['to'] === '2348012223333' && ! isset($r['api_token']) && str_contains($r['body'], 'Welcome'));
        $this->assertDatabaseHas('member_alerts', ['provider_id' => 'test-01', 'status' => 'accepted']);
        $this->assertCount(1, Mail::mailer()->getSymfonyTransport()->messages());
        $this->assertStringNotContainsString('Welcome', DB::table('member_alerts')->first()->body);
    }

    public function test_no_sms_without_consent_and_no_admin_access()
    {
        Http::fake();
        $this->signup(false);
        $this->getJson('/api/alerts')->assertForbidden();
        $this->putJson('/api/alerts', [])->assertForbidden();
        app(MemberMessages::class)->drain();
        Http::assertNothingSent();
        $this->assertDatabaseCount('member_alerts', 1);
    }

    public function test_opt_out_before_queue_drains()
    {
        Http::fake();
        $this->signup();
        $this->postJson('/api/profile', ['name' => 'Example', 'phone' => '08012223333', 'emergency' => 'Example 123', 'sms_alerts' => false, 'email_alerts' => false])->assertOk();
        app(MemberMessages::class)->drain();
        Http::assertNothingSent();
        $this->assertSame(2, MemberAlert::whereStatus('skipped')->count());
    }

    public function test_branch_reminders_and_low_visit()
    {
        $m = $this->signup();
        $s = $this->subscription($m);
        $this->staff();
        $this->putJson('/api/alerts', ['days' => 3, 'visits' => 2, 'email' => ['expiry'], 'sms' => ['low']])->assertOk();
        $this->getJson('/api/alerts')->assertOk()->assertJsonPath('settings.days', 3)->assertJsonMissingPath('recent.data.0.body');
        $this->artisan('auracle:reminders')->assertSuccessful();
        MemberMessages::reminders();
        $this->postJson('/api/attendance/check-in', ['method' => 'manual', 'member_id' => $m->id, 'request_id' => (string) Str::uuid()])->assertJsonPath('result', 'admitted');
        $this->assertDatabaseHas('member_alerts', ['channel' => 'sms', 'topic' => 'low']);
        $this->assertDatabaseHas('member_alerts', ['channel' => 'email', 'topic' => 'expiry']);
        $this->assertDatabaseCount('member_alerts', 4);
    }

    public function test_paid_renewal_only_queues_once()
    {
        $m = $this->signup();
        $s = $this->subscription($m);
        $this->staff();
        $pending = Subscription::create(['member_id' => $m->id, 'plan_id' => $s->plan_id, 'previous_id' => $s->id, 'status' => 'pending', 'payment_status' => 'pending', 'change_kind' => 'renew', 'allowed' => 3]);
        $url = '/api/subscriptions/'.$pending->id.'/manual';
        $body = ['provider' => 'cash', 'amount_minor' => 50000, 'confirmed' => true, 'evidence' => 'testcash'];
        $this->postJson($url, $body)->assertSuccessful();
        $this->postJson($url, $body)->assertConflict();
        MemberMessages::reminders();
        $this->assertEquals(2, MemberAlert::whereTopic('payment')->count());
        $this->assertEquals(2, MemberAlert::whereTopic('renewal')->count());
        $this->assertEquals(0, MemberAlert::whereTopic('expiry')->count());
    }

    public function test_rate_limited_then_accepted()
    {
        Http::fake(['*' => Http::sequence()->push([], 429)->push(['status' => 'success', 'data' => ['message_id' => 'sms-123']])]);
        $this->signup();
        $service = app(MemberMessages::class);
        $service->drain();
        $service->drain();
        Http::assertSentCount(1);
        $this->travel(6)->minutes();
        $service->drain();
        Http::assertSentCount(2);
        $this->assertDatabaseHas('member_alerts', ['channel' => 'sms', 'status' => 'accepted', 'attempts' => 2]);
    }

    public function test_uncertain_response_never_retried()
    {
        Http::fake(['*' => Http::response([], 502)]);
        $this->signup();
        app(MemberMessages::class)->drain();
        app(MemberMessages::class)->drain();
        Http::assertSentCount(1);
        $this->assertDatabaseHas('member_alerts', ['channel' => 'sms', 'status' => 'review']);
    }

    public function test_disabled_channels_and_invalid_number()
    {
        config(['alerts.token' => null, 'alerts.email' => false]);
        $this->signup();
        $this->assertDatabaseCount('member_alerts', 0);
        $this->assertNull(BulkSmsNigeria::number('123'));
        $this->assertSame('2348012223333',BulkSmsNigeria::number('+2348012223333'));
    }
}
