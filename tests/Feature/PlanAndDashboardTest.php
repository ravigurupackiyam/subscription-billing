<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Subscription;
use App\Services\PlanCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Merchant;

class PlanAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    private array $headers = ['X-Api-Key' => 'test-key-123'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-05 12:00:00');
        $this->seed();
    }

    public function test_plan_change_closes_the_old_segment(): void
    {
        $subscription = Subscription::first();
        $scale = Plan::where('name', 'Scale')->first();

        $this->postJson("/api/subscriptions/{$subscription->id}/change-plan", ['plan_id' => $scale->id], $this->headers)->assertOk();

        $segments = $subscription->segments()->get();
        $this->assertCount(2, $segments);
        $this->assertSame('2026-12-04', $segments[0]->ends_on->toDateString());
        $this->assertSame('2026-12-05', $segments[1]->starts_on->toDateString());
    }

    public function test_merchant_can_create_a_plan(): void
    {
        $this->postJson('/api/plans', [
            'name' => 'Starter', 'base_price' => 999, 'billing_cycle' => 'monthly',
            'included_units' => 5000, 'overage_rate' => 0.75,
        ], $this->headers)->assertCreated();
    }

    public function test_updating_a_plan_invalidates_its_cache(): void
    {
        $plan = Plan::first();
        app(PlanCache::class)->get($plan->id);

        $this->patchJson("/api/plans/{$plan->id}", ['base_price' => 4999], $this->headers)->assertOk();

        $this->assertEquals(4999, app(PlanCache::class)->get($plan->id)['base_price']);
    }

    public function test_dashboard_reports_top_customers_and_churn(): void
    {
        $data = $this->getJson('/api/merchants/dashboard', $this->headers)->assertOk()->json();

        $this->assertCount(5, $data['top_customers']);
        $this->assertSame('Beta Retail', $data['top_customers'][0]['customer']);
        $this->assertSame(['Nova Traders', 'QuickMart'], array_column($data['churn_risk'], 'customer'));
    }
}
