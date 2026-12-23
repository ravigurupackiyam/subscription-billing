<?php

namespace Tests\Unit;

use App\Services\BillingCalculator;
use PHPUnit\Framework\TestCase;

class BillingCalculatorTest extends TestCase
{
    private function segment(array $override = []): array
    {
        return $override + [
            'id' => 1, 'starts_on' => '2026-11-01', 'ends_on' => null,
            'base_price' => '4999.00', 'included_units' => 40000, 'overage_rate' => '0.5000',
        ];
    }

    private function november(array $segments, array $usage, ?string $endedOn = null): array
    {
        return (new BillingCalculator)->calculate('2026-11-01', '2026-11-30', $segments, $usage, $endedOn);
    }

    public function test_usage_exactly_at_allowance_has_no_overage(): void
    {
        $bill = $this->november([$this->segment()], ['2026-11-05' => 40000]);

        $this->assertSame('4999.00', $bill['total']);
    }

    public function test_one_unit_over_is_charged(): void
    {
        $bill = $this->november([$this->segment()], ['2026-11-05' => 40001]);

        $this->assertSame('0.50', $bill['overage_amount']);
    }

    public function test_mid_cycle_start_prorates_price_and_allowance(): void
    {
        $bill = $this->november(
            [$this->segment(['starts_on' => '2026-11-16'])],
            ['2026-11-15' => 999, '2026-11-16' => 20010]
        );

        $this->assertSame('2499.50', $bill['base_amount']);
        $this->assertSame(20000, $bill['lines'][0]['included_units']);
        $this->assertSame('5.00', $bill['overage_amount']);
    }

    public function test_plan_change_bills_each_segment_without_carry_over(): void
    {
        $bill = $this->november([
            $this->segment(['ends_on' => '2026-11-10']),
            $this->segment(['id' => 2, 'starts_on' => '2026-11-11', 'base_price' => '14999.00', 'included_units' => 150000, 'overage_rate' => '0.3500']),
        ], ['2026-11-10' => 20000, '2026-11-11' => 1000]);

        $this->assertSame('11665.66', $bill['base_amount']);
        $this->assertSame('3333.50', $bill['overage_amount']);
        $this->assertSame('14999.16', $bill['total']);
    }

    public function test_cancellation_stops_billing_on_end_date(): void
    {
        $bill = $this->november([$this->segment()], ['2026-11-16' => 500], '2026-11-15');

        $this->assertSame('2499.50', $bill['total']);
        $this->assertSame(0, $bill['lines'][0]['used_units']);
    }

    public function test_segment_outside_the_period_is_ignored(): void
    {
        $bill = $this->november([$this->segment(['starts_on' => '2026-12-01'])], []);

        $this->assertSame([], $bill['lines']);
        $this->assertSame('0.00', $bill['total']);
    }

    public function test_leap_february(): void
    {
        $bill = (new BillingCalculator)->calculate('2028-02-01', '2028-02-29', [
            $this->segment(['starts_on' => '2028-02-15', 'base_price' => '2900.00']),
        ], []);

        $this->assertSame('1500.00', $bill['base_amount']);
    }

    public function test_amounts_round_half_up(): void
    {
        $bill = $this->november(
            [$this->segment(['included_units' => 0, 'overage_rate' => '0.0050', 'base_price' => '1000.00', 'starts_on' => '2026-11-30'])],
            ['2026-11-30' => 1]
        );

        $this->assertSame('33.33', $bill['base_amount']);
        $this->assertSame('0.01', $bill['overage_amount']);
    }

    public function test_calendar_periods(): void
    {
        $calc = new BillingCalculator;

        $this->assertSame(['2028-02-01', '2028-02-29'], $calc->period('monthly', '2028-02-10'));
        $this->assertSame(['2026-01-01', '2026-12-31'], $calc->period('yearly', '2026-07-04'));
    }
}
