<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesMarketplace;
use Tests\TestCase;

class ApiCatalogTest extends TestCase
{
    use CreatesMarketplace;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::flush();
    }

    private function customerWithToken(string $token = 'customer-token'): User
    {
        $customer = $this->makeCustomer();
        $customer->update(['api_token' => $token]);

        return $customer;
    }

    public function test_a_customer_can_manage_delivery_addresses(): void
    {
        $this->customerWithToken();

        $created = $this->withToken('customer-token')->postJson('/api/v1/customer/addresses', [
            'label' => 'Home',
            'recipient_name' => 'Ayesha Rahman',
            'phone' => '01700000000',
            'address_line' => '12 Lake Road',
            'area' => 'Dhanmondi',
            'city' => 'Dhaka',
            'state' => 'Dhaka',
            'pincode' => '1205',
            'is_default' => true,
        ])->assertCreated()->json('data.address');

        $this->assertTrue($created['is_default']);

        $this->withToken('customer-token')
            ->getJson('/api/v1/customer/addresses')
            ->assertOk()
            ->assertJsonCount(2, 'data.addresses');

        $this->withToken('customer-token')
            ->putJson("/api/v1/customer/addresses/{$created['id']}", [
                'label' => 'Home',
                'recipient_name' => 'Ayesha Rahman',
                'phone' => '01700000000',
                'address_line' => '14 Lake Road',
                'area' => 'Dhanmondi',
                'city' => 'Dhaka',
                'state' => 'Dhaka',
                'pincode' => '1205',
            ])
            ->assertOk()
            ->assertJsonPath('data.address.address_line', '14 Lake Road');
    }

    public function test_order_items_expose_name_quantity_and_line_total(): void
    {
        $customer = $this->customerWithToken();
        $provider = $this->makeProvider();
        $item = $this->makeMenuItem($provider);

        $address = $this->addressOf($customer);

        $order = app(OrderService::class)->createFromCart(
            $customer,
            $address,
            [$item->id => 2],
            ['payment_method' => 'cash'],
        );

        $this->withToken('customer-token')
            ->getJson("/api/v1/customer/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.order.items.0.name', $item->name)
            ->assertJsonPath('data.order.items.0.quantity', 2)
            ->assertJsonPath('data.order.items.0.line_total', 400);
    }

    public function test_subscription_plans_and_faqs_are_public(): void
    {
        SubscriptionPlan::create([
            'name' => 'Lunch 30',
            'meal_period' => 'lunch',
            'duration_days' => 30,
            'meals_per_week' => 6,
            'price' => 4500,
            'is_active' => true,
        ]);

        $this->getJson('/api/v1/subscription-plans')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data.plans');

        $this->getJson('/api/v1/faqs')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['categories', 'uncategorized']]);
    }

    public function test_a_customer_can_update_their_profile(): void
    {
        $customer = $this->customerWithToken();

        $this->withToken('customer-token')
            ->putJson('/api/v1/customer/profile', [
                'name' => 'Ayesha Updated',
                'email' => $customer->email,
                'phone' => $customer->phone,
                'dietary_preferences' => 'No beef',
            ])
            ->assertOk()
            ->assertJsonPath('data.user.name', 'Ayesha Updated');
    }
}
