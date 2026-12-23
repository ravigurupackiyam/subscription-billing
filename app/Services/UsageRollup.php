<?php

namespace App\Services;

use App\Models\UsageEvent;
use App\Models\DailyUsage;

class UsageRollup
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function rebuild(array $customerIds, string $from, string $to): void
    {
        UsageEvent::query()
            ->selectRaw('merchant_id, customer_id, occurred_on as usage_date, SUM(units) as units')
            ->whereIn('customer_id', $customerIds)
            ->whereBetween('occurred_on', [$from, $to])
            ->groupBy('merchant_id', 'customer_id', 'occurred_on')
            ->get()
            ->map(fn($r) => [
                'merchant_id' => $r->merchant_id,
                'customer_id' => $r->customer_id,
                'usage_date' => $r->usage_date,
                'units' => (int) $r->units,
            ])
            ->chunk(1000)
            ->each(fn($rows) => DailyUsage::upsert(
                $rows->values()->all(),
                ['customer_id', 'usage_date'],
                ['units']
            ));
    }
}
