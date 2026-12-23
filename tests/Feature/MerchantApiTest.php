<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Merchant;

class MerchantApiTest extends TestCase
{
    use RefreshDatabase;

     protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_creates_a_merchant_whose_key_works(): void
    {
        config(['billing.admin_token' => 'secret']);

        $response = $this->postJson('/api/merchants', ['name' => 'Globex'], ['Authorization' => 'Bearer secret'])
            ->assertCreated();

        $this->postJson('/api/customers', ['customer_ref' => 'c1', 'name' => 'First'], ['X-Api-Key' => $response['api_key']])
            ->assertCreated();
        $this->assertDatabaseMissing('merchants', ['api_key_hash' => $response['api_key']]);
    }

    public function test_merchant_creation_needs_the_admin_token(): void
    {
        config(['billing.admin_token' => 'secret']);

        $this->postJson('/api/merchants', ['name' => 'Globex'])->assertUnauthorized();
        $this->postJson('/api/merchants', ['name' => 'Globex'], ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
    }

    public function test_merchant_creation_is_off_when_no_token_is_configured(): void
    {
        config(['billing.admin_token' => null]);

        $this->postJson('/api/merchants', ['name' => 'Globex'], ['Authorization' => 'Bearer '])->assertUnauthorized();
    }

    public function test_customer_ref_is_unique_per_merchant(): void
    {
        $headers = ['X-Api-Key' => 'test-key-123'];

        $this->postJson('/api/customers', ['customer_ref' => 'new-1', 'name' => 'New'], $headers)->assertCreated();
        $this->postJson('/api/customers', ['customer_ref' => 'new-1', 'name' => 'New'], $headers)->assertUnprocessable();
    }
}
