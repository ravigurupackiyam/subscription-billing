<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;

class BillingCalculator
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function period(string $cycle, string $date): array
    {
        $d = $this->date($date);
        return $cycle === 'yearly'
            ? [$d->format('Y-01-01'), $d->format('Y-12-31')]
            : [$d->format('Y-m-01'), $d->format('Y-m-t')];
    }

    public function calculate(string $periodStart, string $periodEnd, array $segments, array $usage, ?string $endedOn = null): array
    {
        $periodDays = $this->days($periodStart, $periodEnd);
        $lines = [];
        $base = $overage = '0.00';

        foreach ($segments as $s) {
            $from = max($s['starts_on'], $periodStart);
            $to = min($s['ends_on'] ?? $periodEnd, $endedOn ?? $periodEnd, $periodEnd);

            if ($from > $to) {
                continue;
            }

            $days = $this->days($from, $to);
            $included = intdiv($s['included_units'] * $days, $periodDays);

            $used = 0;
            foreach ($usage as $date => $units) {
                if ($date >= $from && $date <= $to) {
                    $used += $units;
                }
            }

            $over = max(0, $used - $included);
            $lineBase = $this->round(bcdiv(bcmul((string) $s['base_price'], (string) $days, 6), (string) $periodDays, 6));
            $lineOverage = $this->round(bcmul((string) $over, (string) $s['overage_rate'], 6));

            $lines[] = [
                'subscription_segment_id' => $s['id'],
                'from_date' => $from,
                'to_date' => $to,
                'included_units' => $included,
                'used_units' => $used,
                'overage_units' => $over,
                'base_amount' => $lineBase,
                'overage_amount' => $lineOverage,
            ];

            $base = bcadd($base, $lineBase, 2);
            $overage = bcadd($overage, $lineOverage, 2);
        }

        return [
            'lines' => $lines,
            'base_amount' => $base,
            'overage_amount' => $overage,
            'total' => bcadd($base, $overage, 2),
        ];
    }

    private function date(string $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date, new DateTimeZone('UTC'));
    }

    private function days(string $from, string $to): int
    {
        return $this->date($from)->diff($this->date($to))->days + 1;
    }

    private function round(string $amount): string
    {
        return bcadd($amount, '0.005', 2);
    }
}
