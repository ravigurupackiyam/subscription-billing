<?php

namespace App\Services;

use App\Models\Merchant;
use Carbon\CarbonImmutable;
use App\Models\Subscription;
use App\Models\DailyUsage;

class MerchantDashboard
{
    /**
     * Create a new class instance.
     */
    public function __construct(private BillingCalculator $calculator, private PlanCache $plans) {}

    public function build(Merchant $merchant)
    {
        $today = CarbonImmutable::today(config('billing.timezone'));
        $names = $merchant->customers()->pluck('name', 'id');
        $cycle = $this->cycle($merchant, $today);

        $top = $this->usage($merchant, $today->startOfMonth(), $today)
            ->selectRaw('customer_id, SUM(units) as units')
            ->groupBy('customer_id')->orderByDesc('units')->limit(5)->get()
            ->map(fn($r) => [
                'customer' => $names[$r->customer_id],
                'units' => (int) $r->units,
                'percent_of_allowance' => $cycle['percent'][$r->customer_id] ?? null,
            ]);

        $trend = $this->usage($merchant, $today->subDays(29), $today)
            ->selectRaw('usage_date, SUM(units) as units')
            ->groupBy('usage_date')->orderBy('usage_date')->get();

        return [
            'merchant' => $merchant->name,
            'active_plans' => $cycle['plans'],
            'cycle_usage' => $cycle['used'],
            'cycle_allowance' => $cycle['allowance'],
            'projected_overage_revenue' => $cycle['projected'],
            'top_customers' => $top->all(),
            'daily_trend' => $trend->all(),
            'churn_risk' => $this->churn($merchant, $today, $names->all()),
        ];
    }

    private function cycle(Merchant $merchant, CarbonImmutable $today): array
    {
        $date = $today->toDateString();
        $used = $allowance = 0;
        $projected = '0.00';
        $percent = $planIds = [];

        Subscription::with('segments')
            ->where('merchant_id', $merchant->id)
            ->whereDate('started_on', '<=', $date)
            ->where(fn($q) => $q->whereNull('ended_on')->orWhereDate('ended_on', '>=', $date))
            ->chunkById(500, function ($subscriptions) use (&$used, &$allowance, &$projected, &$percent, &$planIds, $today, $date) {
                $rows = DailyUsage::whereIn('customer_id', $subscriptions->pluck('customer_id'))
                    ->whereBetween('usage_date', [$today->startOfYear()->toDateString(), $date])
                    ->get()->groupBy('customer_id');

                foreach ($subscriptions as $s) {
                    $current = $s->segments->last();
                    [$start, $end] = $this->calculator->period($current->billing_cycle, $date);
                    $usage = ($rows[$s->customer_id] ?? collect())
                        ->where('usage_date', '>=', $start)->pluck('units', 'usage_date')->all();

                    $terms = $s->segments->map->toTerms()->all();
                    $endedOn = $s->ended_on?->toDateString();

                    $bill = $this->calculator->calculate($start, $end, $terms, $usage, $endedOn);
                    $mine = array_sum(array_column($bill['lines'], 'used_units'));
                    $limit = array_sum(array_column($bill['lines'], 'included_units'));

                    $from = CarbonImmutable::parse(max($start, $s->started_on->toDateString()));
                    $elapsed = (int) $from->diffInDays(CarbonImmutable::parse($date)) + 1;
                    $lastDay = min($endedOn ?? $end, $end);
                    $remaining = (int) CarbonImmutable::parse($date)->diffInDays(CarbonImmutable::parse($lastDay));
                    $usage[$lastDay] = ($usage[$lastDay] ?? 0) + intdiv($mine * $remaining, $elapsed);
                    $forecast = $this->calculator->calculate($start, $end, $terms, $usage, $endedOn);

                    $used += $mine;
                    $allowance += $limit;
                    $projected = bcadd($projected, $forecast['overage_amount'], 2);
                    $percent[$s->customer_id] = $limit ? (int) round($mine * 100 / $limit) : null;
                    $planIds[$current->plan_id] = true;
                }
            });

        $plans = array_map(fn($id) => $this->plans->get($id)['name'], array_keys($planIds));
        return compact('used', 'allowance', 'projected', 'percent', 'plans');
    }

    private function usage(Merchant $merchant, CarbonImmutable $from, CarbonImmutable $to)
    {
        return DailyUsage::where('merchant_id', $merchant->id)
            ->whereBetween('usage_date', [$from->toDateString(), $to->toDateString()]);
    }

    private function churn(Merchant $merchant, CarbonImmutable $today, array $names): array
    {
        $asOf = $today->subDay(); // completed days only
        $start = $asOf->startOfMonth();
        $previousStart = $start->subMonth();
        $previousEnd = $previousStart->addDays($asOf->day - 1)->min($previousStart->endOfMonth());

        $sum = fn($from, $to) => $this->usage($merchant, $from, $to)
            ->selectRaw('customer_id, SUM(units) as units')->groupBy('customer_id')->pluck('units', 'customer_id');

        $current = $sum($start, $asOf);

        return $sum($previousStart, $previousEnd)
            ->map(fn($previous, $id) => [
                'customer' => $names[$id],
                'drop_percent' => (int) round(100 - ($current[$id] ?? 0) * 100 / $previous),
                'at_risk' => ($current[$id] ?? 0) * 2 < $previous,
            ])
            ->where('at_risk', true)->sortByDesc('drop_percent')
            ->map(fn($r) => ['customer' => $r['customer'], 'drop_percent' => $r['drop_percent']])
            ->values()->all();
    }
}
