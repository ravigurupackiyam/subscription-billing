<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\Customer;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use App\Services\BillingCalculator;
use App\Jobs\GenerateInvoice;
use App\Jobs\AggregateDailyUsage;
use Illuminate\Support\Facades\Schedule;

Artisan::command('usage:aggregate {date?}', function () {
    $today = CarbonImmutable::today(config('billing.timezone'));
    $dates = $this->argument('date')
        ? [$this->argument('date')]
        : [$today->subDay()->toDateString(), $today->toDateString()];

    Customer::select('id')->chunkById(1000, function ($customers) use ($dates) {
        foreach ($dates as $date) {
            AggregateDailyUsage::dispatch($customers->pluck('id')->all(), $date);
        }
    });
});

Artisan::command('billing:invoice', function (BillingCalculator $calculator) {
    $today = CarbonImmutable::today(config('billing.timezone'))->toDateString();

    foreach (['monthly', 'yearly'] as $cycle) {
        [$currentStart] = $calculator->period($cycle, $today);
        $previousDay = CarbonImmutable::parse($currentStart)->subDay()->toDateString();
        [$start, $end] = $calculator->period($cycle, $previousDay);

        Subscription::query()
            ->whereDate('started_on', '<=', $end)
            ->where(fn($q) => $q->whereNull('ended_on')->orWhereDate('ended_on', '>=', $start))
            ->whereHas('segments', fn($q) => $q->where('billing_cycle', $cycle))
            ->whereNotExists(fn($q) => $q->from('invoices')
                ->whereColumn('invoices.subscription_id', 'subscriptions.id')
                ->whereDate('period_start', $start))
            ->chunkById(500, function ($subscriptions) use ($start, $end) {
                foreach ($subscriptions as $subscription) {
                    GenerateInvoice::dispatch($subscription->id, $start, $end);
                }
            });
    }
});

Schedule::command('usage:aggregate')->hourly()->withoutOverlapping();
Schedule::command('billing:invoice')->dailyAt('02:00')->timezone('Asia/Kolkata')->withoutOverlapping();

// Testing purpose
// Schedule::command('usage:aggregate')->everyMinute()->withoutOverlapping();
// Schedule::command('billing:invoice')->everyMinute()->withoutOverlapping();
