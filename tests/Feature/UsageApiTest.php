<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UsageApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function send(string $key, array $body = [])
    {
        return $this->postJson('/api/usage', $body + ['customer_ref' => 'beta-retail', 'units' => 5], [
            'X-Api-Key' => 'test-key-123',
            'Idempotency-Key' => $key,
        ]);
    }

    public function test_retry_does_not_double_count(): void
    {
        $before = DB::table('usage_events')->count();

        $this->send('abc')->assertCreated();
        $this->send('abc')->assertOk()->assertJson(['duplicate' => true]);

        $this->assertDatabaseCount('usage_events', $before + 1);
    }

    public function test_rejected_event_does_not_burn_the_key(): void
    {
        $this->send('abc', ['occurred_at' => '2020-01-01T10:00:00+05:30'])->assertUnprocessable();
        $this->send('abc')->assertCreated();
    }

    public function test_requires_valid_api_key(): void
    {
        $this->postJson('/api/usage', [], ['X-Api-Key' => 'wrong'])->assertUnauthorized();
    }

    public function test_is_rate_limited(): void
    {
        config(['billing.usage_rate_limit' => 2]);

        $this->send('a')->assertCreated();
        $this->send('b')->assertCreated();
        $this->send('c')->assertTooManyRequests();
    }
}
