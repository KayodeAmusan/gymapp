<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class DemoPricingSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new LogicException('Sample prices are limited to local and test databases.');
        }

        DB::transaction(function () {
            if (Plan::whereBranchId(1)->exists()) {
                throw new LogicException('Sample pricing requires an empty branch 1 catalogue.');
            }

            $rates = [
                1 => [50000, 60000, 70000, 40000],
                3 => [90000, 100000, 200000, 50000],
                6 => [100000, 200000, 350000, 70000],
                12 => [200000, 300000, 450000, 100000],
            ];
            foreach ($rates as $months => $prices) {
                foreach (['Single', 'Couples', 'Family', 'Extra child (3–12)'] as $index => $type) {
                    $this->add("$type · $months mo", $months, $prices[$index], $index === 3);
                }
            }
            foreach (['Single' => 100000, 'Couples' => 200000, 'Family' => 300000] as $type => $price) {
                $this->add("Corporate $type · Minimum 8", 12, $price, true);
            }
            $this->add('Gym walk-in · Adult', 0, 4000);
        });
    }

    private function add(string $name, int $months, int $naira, bool $enquiry = false): void
    {
        Plan::create([
            'branch_id' => 1,
            'name' => $name,
            'kind' => $months ? 'period' : 'visits',
            'duration' => $months === 12 ? 1 : ($months ?: null),
            'unit' => $months === 12 ? 'year' : ($months ? 'month' : null),
            'visit_limit' => $months ? null : 1,
            'price_minor' => $naira * 100,
            'currency' => 'NGN',
            'enabled' => !$enquiry,
            'enquiry_only' => $enquiry,
        ]);
    }
}
