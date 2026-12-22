<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoDashboardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_demo_populates_both_dashboards_once(): void
    {
        $password = bin2hex(random_bytes(12));
        $owner = User::create(['name' => 'Owner', 'role' => 'super', 'branch_id' => 1,
            'email' => 'owner@example.invalid', 'password' => bin2hex(random_bytes(12))]);
        $this->artisan('db:seed', ['--class' => 'DemoDashboardSeeder'])
            ->expectsQuestion('Local demo member password (12–72 characters)', $password)
            ->assertSuccessful();
        $this->assertDatabaseCount('members', 35);
        $this->assertDatabaseCount('plans', 20);
        $this->assertDatabaseCount('attendance', 490);
        $this->assertDatabaseCount('receipts', 30);
        $this->assertSame(0, DB::table('attendance as a')->join('subscriptions as s', 's.id', '=', 'a.subscription_id')
            ->where('result', 'admitted')->where(fn ($q) => $q->whereColumn('occurred_at', '<', 'starts_at')
                ->orWhereColumn('occurred_at', '>=', 'ends_at'))->count());
        $data = $this->actingAs($owner)->getJson('/api/overview')->assertOk()
            ->assertJsonPath('metrics.Active', 24)->assertJsonPath('metrics.Expired', 4)
            ->assertJsonPath('pending', 5)->json();
        $this->assertCount(7, collect($data['renewals'])->filter(fn ($r) => now()->between(
            \Carbon\Carbon::parse($r['ends_at'])->subDays(30), \Carbon\Carbon::parse($r['ends_at']))));
        $user = User::whereEmailLookup(User::lookup('monthly@example.invalid'))->firstOrFail();
        $this->assertTrue(Hash::check($password, $user->password));
        $this->flushSession();
        $this->actingAs($user)->getJson('/api/attendance')->assertOk()->assertJsonPath('rows.total', 17);
        $this->expectException(\LogicException::class);
        (new DemoDashboardSeeder)->run();
    }

    public function test_demo_refuses_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->expectExceptionMessage('Dashboard examples require a local or testing environment.');
        (new DemoDashboardSeeder)->run();
    }
}
