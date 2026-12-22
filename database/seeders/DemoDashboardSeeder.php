<?php

namespace Database\Seeders;

use App\Brand;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Receipt;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use LogicException;

class DemoDashboardSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new LogicException('Dashboard examples require a local or testing environment.');
        }
        $branch = DB::table('branches')->find(1);
        if ($branch?->currency !== 'NGN' || Member::exists() || DB::table('attendance')->exists()) {
            throw new LogicException('Use a fresh NGN demo database without members or attendance.');
        }
        $owner = User::whereBranchId(1)->whereRole('super')->first();
        if (!$owner) {
            throw new LogicException('Run php artisan auracle:owner first.');
        }
        $password = $this->command->secret('Local demo member password (12–72 characters)');
        Validator::make(['password' => $password], ['password' => 'required|string|min:12|max:72'])->validate();

        DB::transaction(function () use ($owner, $password, $branch) {
            if (!Plan::whereBranchId(1)->exists()) {
                $this->call(DemoPricingSeeder::class);
            }
            $plans = Plan::whereBranchId(1)->whereEnabled(true)->whereCurrency('NGN')
                ->where('kind', 'period')->where('unit', 'month')->get()->keyBy('name');
            $now = CarbonImmutable::now($branch->timezone);
            $brand = Brand::receipt();
            $unusedPassword = Hash::make(Str::random(48));
            $first = ['Amara', 'Tunde', 'Zainab', 'Chidi', 'Amina', 'Yemi', 'Ada'];
            $last = ['Okeke', 'Bello', 'Adebayo', 'Ibrahim', 'Eze'];
            // Term offsets are relative to the seed date so the filters work year-round.
            $offsets = [5, 9, 12, 16, 20, 24, 28, ...range(35, 50), -2, -8, -17, -36, 41, 48];
            for ($i = 0; $i < 35; $i++) {
                $id = sprintf('DEMO-%03d', $i + 1);
                $pending = $i >= 30;
                $suspended = in_array($i, [27, 28], true);
                $months = $i === 0 ? 1 : 3;
                $type = ['Single', 'Couples', 'Family'][$i % 3];
                $plan = $plans->get("$type · $months mo");
                if (!$plan || $plan->duration != $months || !$plan->price_minor) {
                    throw new LogicException('Use the unmodified DemoPricingSeeder catalogue.');
                }
                $end = $i < 29 ? $now->addDays($offsets[$i]) : $now->addMonthsNoOverflow($months);
                $start = $i < 29 ? $end->subMonthsNoOverflow($months) : $now;
                $at = $start->utc();
                $user = User::create([
                    'name' => $first[$i % 7].' '.$last[intdiv($i, 7)],
                    'email' => ($i === 0 ? 'monthly' : strtolower($id)).'@example.invalid',
                    'password' => $i === 0 ? Hash::make($password) : $unusedPassword,
                    'branch_id' => 1, 'role' => 'member', 'created_at' => $at,
                ]);
                $member = Member::create([
                    'member_no' => $id, 'user_id' => $user->id, 'email_alerts' => false, 'created_at' => $at,
                ]);
                $visits = $i >= 29 ? 0 : ($i < 24 ? 17 : 16);
                $sub = Subscription::create([
                    'member_id' => $member->id, 'plan_id' => $plan->id, 'change_kind' => 'new',
                    'status' => $pending ? 'pending' : ($suspended ? 'suspended' : 'active'),
                    'payment_status' => $pending ? 'pending' : 'paid', 'used' => $visits,
                    'starts_at' => $pending ? null : $at, 'ends_at' => $pending ? null : $end->utc(),
                    'created_at' => $at,
                ]);
                if ($pending) {
                    continue;
                }
                $payment = Payment::create([
                    'branch_id' => 1, 'subscription_id' => $sub->id, 'reference' => $id,
                    'merchant' => 'Demo gym', 'provider' => $i % 2 ? 'cash' : 'transfer',
                    'external_id' => "SLIP-$id", 'status' => 'paid', 'amount_minor' => $plan->price_minor,
                    'currency' => 'NGN', 'recorded_by' => $owner->id, 'checked_at' => $at, 'created_at' => $at,
                ]);
                Receipt::create([
                    'subscription_id' => $sub->id, 'payment_id' => $payment->id, 'number' => "RC-$id",
                    'issued_at' => $at, 'snapshot' => [
                        'brand' => $brand, 'name' => $user->name, 'member' => $id, 'plan' => $plan->name,
                        'starts' => $at->toIso8601String(), 'ends' => $end->utc()->toIso8601String(),
                    ],
                ]);
                $latest = $end->min($now)->subMinutes(10 + $i * 7)->subDays($suspended ? 5 : $i % 3);
                $events = [];
                for ($j = 0; $j < $visits; $j++) {
                    $when = $latest->subDays($j + intdiv($j, 4))->subMinutes(($i + $j) % 47);
                    $events[] = $this->event($sub, $owner, $when, 'admitted', $j % 2 ? 'qr' : 'manual');
                }
                if ($i === 23 || $i === 27) {
                    $events[] = $this->event($sub, $owner, $now->subMinutes($i), $suspended ? 'suspended' : 'expired', 'manual');
                }
                DB::table('attendance')->insert($events);
            }
        });
        $this->command->info('Demo ready. Sign in as monthly@example.invalid with your chosen password.');
    }

    private function event(Subscription $sub, User $owner, CarbonImmutable $when, string $result, string $method): array
    {
        $request = (string) Str::uuid();
        return [
            'request_id' => $request, 'fingerprint' => hash('sha256', $request),
            'branch_id' => 1, 'staff_id' => $owner->id, 'member_id' => $sub->member_id,
            'subscription_id' => $sub->id, 'method' => $method, 'result' => $result,
            'occurred_at' => $when->utc(),
        ];
    }
}
