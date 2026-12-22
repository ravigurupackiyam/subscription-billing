<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Merchant;
use App\Models\UsageEvent;
use App\Models\DailyUsage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $key = 'key_' . Str::random(40);
        $merchant = Merchant::create(['name' => 'Acme Corp', 'api_key' => $key, 'api_key_hash' => hash('sha256', $key)]);
        $terms = ['base_price' => 4999, 'billing_cycle' => 'monthly', 'included_units' => 40000, 'overage_rate' => 0.5];
        $plan = $merchant->plans()->create(['name' => 'Growth'] + $terms);
        $merchant->plans()->create(['name' => 'Scale', 'base_price' => 14999, 'included_units' => 150000, 'overage_rate' => 0.35] + $terms);

        $today = CarbonImmutable::today(config('billing.timezone'));
        $first = $today->startOfMonth()->subMonth();

        $customers = [
            'Beta Retail' => [1500, 1900],
            'Craft Foods' => [1200, 1400],
            'Delta Mart' => [1100, 1250],
            'Nova Traders' => [1000, 380],
            'QuickMart' => [900, 400],
            'Zen Stores' => [500, 550],
        ];

        foreach ($customers as $name => [$previous, $current]) {
            $customer = $merchant->customers()->create(['external_ref' => str($name)->slug(), 'name' => $name]);
            $start = $name === 'Zen Stores' ? $first->addDays(15) : $first; // mid-cycle start

            $subscription = $customer->subscriptions()->create(['merchant_id' => $merchant->id, 'started_on' => $start]);
            $subscription->segments()->create(['plan_id' => $plan->id, 'starts_on' => $start] + $terms);

            $events = $daily = [];
            for ($day = $start; $day < $today; $day = $day->addDay()) {
                $row = ['merchant_id' => $merchant->id, 'customer_id' => $customer->id];
                $units = $day->month === $today->month ? $current : $previous;
                $events[] = $row + ['units' => $units, 'occurred_on' => $day->toDateString()];
                $daily[] = $row + ['units' => $units, 'usage_date' => $day->toDateString()];
            }
            UsageEvent::insert($events);
            DailyUsage::insert($daily);
        }
    }
}
