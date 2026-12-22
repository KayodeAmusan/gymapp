<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private User $desk;

    private User $person;

    private Member $m;

    private Subscription $sub;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['person' => 'member', 'desk' => 'receptionist'] as $name => $role) {
            $this->$name = User::create(['branch_id' => 1, 'role' => $role, 'name' => 'Visit '.$name, 'email' => $role.'@example.org', 'password' => bin2hex(random_bytes(12))]);
        }
        $this->m = Member::create(['member_no' => 'AU-TEST123', 'phone' => '0801 222 3333', 'user_id' => $this->person->id]);
        $p = Plan::create(['branch_id' => 1, 'name' => 'Single', 'price_minor' => 20000, 'currency' => 'NGN', 'kind' => 'visits', 'visit_limit' => 1]);
        $this->sub = Subscription::create(['member_id' => $this->m->id, 'plan_id' => $p->id, 'status' => 'active', 'payment_status' => 'paid', 'allowed' => 1, 'change_kind' => 'new', 'starts_at' => now()->subDay()]);
    }

    private function asUser($user)
    {
        $this->flushSession();
        $this->actingAs($user);
    }

    private function code()
    {
        $this->asUser($this->person);

        return $this->postJson('/api/attendance/pass')->assertOk()['code'];
    }

    private function visit($code = null, $id = null)
    {
        $this->asUser($this->desk);

        return $this->postJson('/api/attendance/check-in', ['request_id' => $id ?? (string) Str::uuid()] + ($code ? ['method' => 'qr', 'code' => $code] : ['method' => 'manual', 'member_id' => $this->m->id]));
    }

    public function test_manual_search_last_visit_and_retry()
    {
        $this->asUser($this->desk);
        foreach (['Visit', 'AU-TEST123', '+2348012223333'] as $term) {
            $this->postJson('/api/attendance/search', ['query' => $term])->assertOk()->assertJsonPath('0.id', $this->m->id);
        }
        $id = (string) Str::uuid();
        $this->visit(null, $id)->assertOk()->assertJsonPath('result', 'admitted')->assertJsonPath('remaining', 0);
        $this->travel(20)->seconds();
        $this->visit(null, $id)->assertJsonPath('replayed', true);
        $this->visit()->assertJsonPath('result', 'exhausted');
        $this->assertEquals(1, $this->sub->refresh()->used);
        $this->getJson('/api/attendance')->assertJsonPath('visits', 1)->assertJsonPath('declined', 1);
        $this->assertDatabaseCount('attendance', 2);
    }

    public function test_qr_one_use_and_cross_method_cooldown()
    {
        $this->sub->update(['allowed' => 3]);
        $code = $this->code();
        $this->visit($code)->assertJsonPath('result', 'admitted')->assertJsonPath('remaining', 2);
        $this->visit($code)->assertJsonPath('result', 'used_code');
        $this->visit()->assertJsonPath('result', 'duplicate');
        $this->travel(11)->seconds();
        $this->visit()->assertJsonPath('remaining', 1);
        $this->assertEquals(2, $this->sub->refresh()->used);
        $this->asUser($this->person);
        $this->getJson('/api/attendance?result=admitted')->assertJsonPath('rows.total', 2);
    }

    public function test_expired_replaced_and_invalid_pass()
    {
        $old = $this->code();
        $current = $this->code();
        $this->visit($old)->assertJsonPath('result', 'invalid_code');
        $this->travel(61)->seconds();
        $this->visit($current)->assertJsonPath('result', 'expired_code');
        $this->visit('not-a-pass')->assertJsonPath('result', 'invalid_code');
        $this->assertEquals(0, $this->sub->refresh()->used);
    }

    public function test_denials_do_not_consume_visits()
    {
        foreach (['suspended', 'cancelled', 'pending'] as $state) {
            $this->sub->update(['status' => $state]);
            $this->visit()->assertJsonPath('result', $state);
        }
        $this->sub->update(['status' => 'active', 'ends_at' => now()->subSecond()]);
        $this->visit()->assertJsonPath('result', 'expired');
        $this->sub->update(['ends_at' => null, 'starts_at' => now()->addHour()]);
        $this->visit()->assertJsonPath('result', 'scheduled');
        $this->sub->update(['starts_at' => now()->subHour(), 'payment_status' => 'pending']);
        $this->visit()->assertJsonPath('result', 'unpaid');
        $this->assertEquals(0, $this->sub->refresh()->used);
    }

    public function test_unlimited_records_usage_and_rejects_self_admission()
    {
        $this->sub->update(['allowed' => null]);
        $this->asUser($this->person);
        $this->postJson('/api/attendance/check-in', [])->assertForbidden();
        $this->postJson('/api/attendance/search', [])->assertForbidden();
        $this->visit()->assertJsonPath('result', 'admitted')->assertJsonPath('remaining', null);
        $this->assertEquals(1, $this->sub->refresh()->used);
        $this->postJson('/api/attendance/pass')->assertForbidden();
    }

    public function test_wrong_branch_does_not_consume_qr()
    {
        $code = $this->code();
        DB::table('branches')->insert(['name' => 'Other', 'timezone' => 'UTC', 'currency' => 'NGN']);
        $this->desk->update(['branch_id' => 2]);
        $this->visit($code)->assertJsonPath('result', 'invalid_code')->assertJsonPath('name', null);
        $this->visit()->assertJsonPath('result', 'unknown_member');
        $this->desk->update(['branch_id' => 1]);
        $this->visit($code)->assertJsonPath('result','admitted');
        $this->getJson('/api/attendance')->assertJsonPath('rows.total',1);
    }

    public function test_dashboard_scopes_visits_and_renewals(): void
    {
        $this->visit()->assertOk();
        $this->sub->update(['allowed'=>null, 'ends_at'=>now()->addDays(5)]);
        $this->asUser($this->person);
        $this->getJson('/api/overview')->assertOk()->assertJsonMissingPath('renewals')
            ->assertJsonMissingPath('collections')->assertJsonCount(1,'visits.recent')->assertJsonCount(30,'visits.days');
        $this->asUser($this->desk);
        $this->getJson('/api/overview')->assertJsonMissingPath('collections')->assertJsonMissingPath('renewals');
        $this->desk->update(['role'=>'admin']);
        $this->getJson('/api/overview')->assertJsonPath('renewals.0.id',$this->m->id)->assertJsonPath('collections.today',0);
        $this->sub->update(['ends_at'=>now()->subHour()]);
        $this->getJson('/api/overview')->assertJsonCount(1,'renewals');
        $next=$this->sub->replicate();
        $next->fill(['starts_at'=>now()->addDay(),'ends_at'=>now()->addMonth()])->save();
        $this->getJson('/api/overview')->assertJsonCount(0,'renewals');
        $next->update(['starts_at'=>now()->subMinute()]);
        $this->getJson('/api/overview')->assertJsonCount(1,'renewals');
        $this->person->update(['enabled'=>false]);
        $this->getJson('/api/overview')->assertJsonCount(0,'renewals');
    }
}
