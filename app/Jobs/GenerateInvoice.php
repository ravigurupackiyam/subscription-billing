<?php

namespace App\Jobs;

use App\Models\Invoice;
use App\Models\DailyUsage;
use App\Models\Subscription;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\BillingCalculator;
use App\Services\UsageRollup;
use Throwable;

class GenerateInvoice implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public int $tries = 3;

    public int $backoff = 30;

    public int $uniqueFor = 600;

    public function __construct(public int $subscriptionId, public string $start, public string $end)
    {
        //
    }

    public function uniqueId(): string
    {
        return "{$this->subscriptionId}:{$this->start}";
    }

    /**
     * Execute the job.
     */
    public function handle(BillingCalculator $calculator, UsageRollup $rollup): void
    {
        try {
            DB::transaction(function () use ($calculator, $rollup) {
                $subscription = Subscription::lockForUpdate()->findOrFail($this->subscriptionId);
                $key = ['subscription_id' => $subscription->id, 'period_start' => $this->start];

                if (Invoice::where($key)->exists()) {
                    return;
                }

                $rollup->rebuild([$subscription->customer_id], $this->start, $this->end);

                $usage = DailyUsage::where('customer_id', $subscription->customer_id)
                    ->whereBetween('usage_date', [$this->start, $this->end])
                    ->pluck('units', 'usage_date')
                    ->all();

                $segments = $subscription->segments->map->toTerms()->all();

                $bill = $calculator->calculate(
                    $this->start,
                    $this->end,
                    $segments,
                    $usage,
                    $subscription->ended_on?->toDateString()
                );

                $invoice = Invoice::create($key + [
                    'merchant_id' => $subscription->merchant_id,
                    'customer_id' => $subscription->customer_id,
                    'period_end' => $this->end,
                    'base_amount' => $bill['base_amount'],
                    'overage_amount' => $bill['overage_amount'],
                    'total' => $bill['total'],
                ]);

                $invoice->lines()->createMany($bill['lines']);
            }, 3);
        } catch (Throwable $e) {
             Log::error('Order creation failed: ' . $e->getMessage());
        }
    }
}
