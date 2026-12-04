<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesMarketplace;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use CreatesMarketplace;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::flush();
    }

    public function test_a_customer_can_register_through_the_api_and_receive_a_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'API Customer',
            'email' => 'api-customer@example.test',
            'phone' => '9800011111',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'role' => 'customer',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['user' => ['id', 'email', 'role'], 'api_token']]);

        $this->assertNotEmpty($response->json('data.api_token'));
        $this->assertDatabaseHas('users', ['email' => 'api-customer@example.test']);
    }

    public function test_public_registration_cannot_create_an_admin_via_api(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Sneaky',
            'email' => 'sneaky-api@example.test',
            'phone' => '9800022222',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'role' => 'admin',
        ])->assertStatus(422)->assertJsonValidationErrors('role');
    }

    public function test_login_returns_an_api_token(): void
    {
        User::factory()->customer()->create([
            'email' => 'login-api@example.test',
            'password' => 'secret-password',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'login-api@example.test',
            'password' => 'secret-password',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['user' => ['id'], 'api_token']]);
    }

    public function test_login_with_wrong_password_is_rejected(): void
    {
        User::factory()->customer()->create([
            'email' => 'login-api@example.test',
            'password' => 'secret-password',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'login-api@example.test',
            'password' => 'nope',
        ])->assertStatus(401)->assertJsonPath('success', false);
    }

    public function test_protected_endpoints_require_a_token(): void
    {
        $this->getJson('/api/v1/customer/orders')->assertStatus(401);
        $this->getJson('/api/v1/auth/me')->assertStatus(401);
    }

    public function test_the_me_endpoint_returns_the_authenticated_user(): void
    {
        $customer = $this->makeCustomer();
        $customer->update(['api_token' => 'test-token-123']);

        $this->withToken('test-token-123')
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.id', $customer->id)
            ->assertJsonPath('data.user.role', 'customer');
    }

    public function test_the_providers_endpoint_lists_verified_providers(): void
    {
        $this->makeProvider('cook', ['is_verified' => true]);

        $this->getJson('/api/v1/providers')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => [['id', 'provider_name', 'latitude']]]);
    }

    public function test_a_customer_can_place_an_order_through_the_api(): void
    {
        Setting::set('delivery_fee', 30);
        Setting::set('free_delivery_above', 500);
        Setting::set('platform_fee_percent', 5);

        $customer = $this->makeCustomer();
        $customer->update(['api_token' => 'order-token']);
        $item = $this->makeMenuItem($this->makeProvider(), ['price' => 200]);

        $response = $this->withToken('order-token')->postJson('/api/v1/customer/orders', [
            'address_id' => $this->addressOf($customer)->id,
            'payment_method' => 'cash',
            'items' => [
                ['menu_item_id' => $item->id, 'quantity' => 2],
            ],
            // Attempt to tamper with totals — must be ignored.
            'total' => 1,
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.order.total', 450)
            ->assertJsonPath('data.order.payment_status', 'pending');

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_a_customer_cannot_view_someone_elses_order(): void
    {
        $owner = $this->makeCustomer();
        $owner->update(['api_token' => 'owner-token']);
        $item = $this->makeMenuItem($this->makeProvider());

        $order = app(\App\Services\OrderService::class)->createFromCart(
            $owner,
            $this->addressOf($owner),
            [$item->id => 1],
            ['payment_method' => 'cash'],
        );

        $stranger = $this->makeCustomer();
        $stranger->update(['api_token' => 'stranger-token']);

        $this->withToken('stranger-token')
            ->getJson("/api/v1/customer/orders/{$order->id}")
            ->assertForbidden();
    }

    public function test_logout_clears_the_token(): void
    {
        $customer = $this->makeCustomer();
        $customer->update(['api_token' => 'logout-token']);

        $this->withToken('logout-token')
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNull($customer->fresh()->api_token);
    }
}