<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    private function account($role = 'admin', $branch = 1)
    {
        $this->flushSession();

        return User::create(['name' => 'Staff', 'email' => uniqid().'@example.org', 'branch_id' => $branch, 'role' => $role, 'password' => bin2hex(random_bytes(12))]);
    }

    private function signup()
    {
        $pw = bin2hex(random_bytes(10));

        return ['adult'=>true, 'privacy_seen'=>true, 'name' => 'A Member', 'phone' => '+234 123456789', 'emergency' => 'Contact 12345678', 'email' => 'member@example.org', 'password' => $pw, 'password_confirmation' => $pw, 'role' => 'super'];
    }

    private function setupMember()
    {
        $this->postJson('/api/register', $this->signup())->assertOk()->assertJsonPath('user.role', 'member');

        return Member::firstOrFail();
    }

    private function plan($price = 0)
    {
        return Plan::create(['branch_id' => 1, 'name' => 'Visit pack', 'kind' => 'visits', 'visit_limit' => 5, 'currency' => 'NGN', 'price_minor' => $price]);
    }

    private function requestPlan($p)
    {
        return ['plan_id' => $p->id, 'change_kind' => 'new', 'previous_id' => null];
    }

    public function test_register_and_login()
    {
        $data = $this->signup();
        $this->postJson('/api/register', $data)->assertOk();
        $this->assertNotSame($data['email'], DB::table('users')->value('email'));
        $this->getJson('/api/overview')->assertOk()->assertJsonPath('member.name', 'A Member');
        $this->postJson('/api/logout')->assertOk();
        $this->getJson('/api/overview')->assertUnauthorized();
        $this->postJson('/api/register', $data)->assertUnprocessable();
        $this->postJson('/api/login', $data)->assertOk();
    }

    public function test_branch_and_roles()
    {
        $m = $this->setupMember();
        $this->getJson('/api/members')->assertForbidden();
        $this->postJson('/api/plans', [])->assertForbidden();
        $this->postJson('/api/members/1/subscriptions', $this->requestPlan($this->plan()))->assertForbidden();
        $this->actingAs($this->account('receptionist'))->getJson('/api/overview')->assertOk()->assertJsonMissingPath('activity');
        $this->getJson('/api/staff')->assertForbidden();
        $this->postJson('/api/plans', [])->assertForbidden();
        DB::table('branches')->insert(['name' => 'Other', 'timezone' => 'UTC', 'currency' => 'NGN']);
        $this->actingAs($this->account('admin', 2))->getJson('/api/members/1')->assertNotFound();
        $this->getJson('/api/members')->assertJsonPath('total', 0);
    }

    public function test_pending_and_replay()
    {
        $m = $this->setupMember();
        $p = $this->plan(150000);
        $url = '/api/members/1/subscriptions';
        $this->postJson($url, $this->requestPlan($p) + ['status' => 'active'])->assertSuccessful()->assertJsonPath('state', 'pending')->assertJsonPath('starts_at', null);
        $this->postJson($url, $this->requestPlan($p))->assertConflict();
        $this->patchJson($url.'/1', ['action' => 'resume', 'reason' => 'testing'])->assertForbidden();
        $this->assertDatabaseCount('subscriptions', 1);
    }

    public function test_admin_grant_and_adjust()
    {
        $this->setupMember();
        $this->actingAs($this->account());
        $p = $this->plan();
        $url = '/api/members/1/subscriptions';
        $this->postJson($url, $this->requestPlan($p))->assertSuccessful()->assertJsonPath('remaining', 5);
        $this->postJson($url, $this->requestPlan($p))->assertConflict();
        $this->patchJson($url.'/1', ['action' => 'adjust', 'delta' => -6, 'reason' => 'testing'])->assertUnprocessable();
        $this->patchJson($url.'/1', ['action' => 'adjust', 'delta' => 2, 'reason' => 'testing'])->assertOk()->assertJsonPath('remaining', 7);
        $this->patchJson($url.'/1', ['action' => 'suspend', 'reason' => 'testing'])->assertOk()->assertJsonPath('state', 'suspended');
        $this->assertDatabaseHas('audit_logs', ['action' => 'subscription.adjust']);
        $this->getJson('/api/overview')->assertJsonPath('metrics.Active', 0);
    }

    public function test_time_plan_and_renewal()
    {
        $this->setupMember();
        $this->actingAs($this->account());
        $this->postJson('/api/plans', ['name' => 'Monthly', 'kind' => 'period', 'duration' => 1, 'unit' => 'month', 'price_minor' => 0])->assertSuccessful();
        $url = '/api/members/1/subscriptions';
        $this->postJson($url, $this->requestPlan(Plan::first()))->assertSuccessful()->assertJsonPath('remaining', null);
        $this->postJson($url, ['previous_id' => 1, 'plan_id' => 1, 'change_kind' => 'renew'])->assertSuccessful()->assertJsonPath('state', 'scheduled');
        $this->travel(32)->days();
        $this->getJson('/api/overview')->assertJsonPath('metrics.Active', 1)->assertJsonPath('metrics.Expired', 0);
        $this->travel(32)->days();
        $this->getJson('/api/overview')->assertJsonPath('metrics.Expired', 1);
    }

    public function test_invitation()
    {
        Notification::fake();
        $this->actingAs($this->account('super'));
        $this->postJson('/api/staff', ['role' => 'admin', 'name' => 'Team', 'email' => 'staff@example.org'])->assertSuccessful();
        Notification::assertSentTo(User::find(2), ResetPassword::class);
        $this->patchJson('/api/staff/2', ['enabled' => false])->assertOk();
    }

    public function test_password_recovery_and_replay()
    {
        $this->setupMember();
        $user = User::first();
        $this->postJson('/api/logout');
        Notification::fake();
        $this->postJson('/api/forgot', ['email' => $user->email])->assertOk();
        $notice = Notification::sent($user, ResetPassword::class)->first();
        $this->assertStringEndsWith('/reset/'.$notice->token, $notice->toMail($user)->actionUrl);
        $pw = bin2hex(random_bytes(10));
        $args = ['email' => $user->email, 'token' => $notice->token, 'password' => $pw, 'password_confirmation' => $pw];
        $this->postJson('/api/reset', $args)->assertOk();
        $this->postJson('/api/reset', $args)->assertUnprocessable();
        $this->postJson('/api/login', $args)->assertOk();
    }

    public function test_staff_code_is_required_and_consumed()
    {
        config(['gym.staff_otp' => true]);
        $staff = $this->account();
        $pw = bin2hex(random_bytes(12));
        $staff->update(['password' => $pw]);
        $this->postJson('/api/login', ['email' => $staff->email, 'password' => $pw])->assertJsonPath('challenge', true);
        $this->assertGuest();
        $message = Mail::mailer()->getSymfonyTransport()->messages()->first()->getOriginalMessage();
        preg_match('/[0-9]{6}/', $message->getTextBody(), $m);
        $this->postJson('/api/challenge', ['code' => $m[0]])->assertOk();
        $this->assertAuthenticatedAs($staff);
        $this->postJson('/api/logout');
        $this->postJson('/api/challenge', ['code' => $m[0]])->assertUnprocessable();
    }

    public function test_walk_in_search_and_profile()
    {
        Notification::fake();
        $this->actingAs($this->account('receptionist'));
        $data = $this->signup();
        unset($data['password'],$data['password_confirmation']);
        $this->postJson('/api/members', $data)->assertSuccessful();
        $this->getJson('/api/members?q=Member')->assertJsonPath('total', 1);
        $this->getJson('/api/members/1')->assertJsonPath('phone', $data['phone']);
        $this->assertEquals('member', Member::first()->user->role);
        $this->flushSession();
        $this->actingAs(Member::first()->user);
        $data['name'] = 'Updated name';
        $this->postJson('/api/profile',$data)->assertJsonPath('user.name','Updated name');
        $this->getJson('/api/overview')->assertJsonPath('member.name','Updated name');
    }
}
