<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\DailyUsage;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use App\Models\Merchant;

class BillingJobsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-05 12:00:00'); // seeder is relative to today
        $this->seed();
    }

    private function invoiceFor(string $ref): Invoice
    {
        return Invoice::where('customer_id', Customer::where('external_ref', $ref)->value('id'))->sole();
    }

    public function test_invoices_are_correct_and_never_duplicated(): void
    {
        DailyUsage::query()->delete(); // the job must rebuild from raw events

        $this->artisan('billing:invoice')->assertSuccessful();
        $this->artisan('billing:invoice')->assertSuccessful();

        $this->assertDatabaseCount('invoices', 6);
        $this->assertEquals(7499.00, $this->invoiceFor('beta-retail')->total);
        $this->assertEquals(2499.50, $this->invoiceFor('zen-stores')->total);
    }

    public function test_invoiced_period_rejects_late_usage(): void
    {
        $this->artisan('billing:invoice');

        $this->postJson('/api/usage', [
            'customer_ref' => 'beta-retail',
            'units' => 1,
            'occurred_at' => '2026-11-20T10:00:00+05:30',
        ], ['X-Api-Key' => 'test-key-123', 'Idempotency-Key' => 'late'])->assertUnprocessable();
    }

    public function test_aggregation_is_safe_to_rerun(): void
    {
        $this->artisan('usage:aggregate', ['date' => '2026-12-01']);
        $this->artisan('usage:aggregate', ['date' => '2026-12-01']);

        $id = Customer::where('external_ref', 'beta-retail')->value('id');

        $this->assertEquals(1900, DailyUsage::where(['customer_id' => $id, 'usage_date' => '2026-12-01'])->value('units'));
    }
}
