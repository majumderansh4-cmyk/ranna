<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Services\OrderService;
use App\Support\Enums\OrderStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesMarketplace;
use Tests\TestCase;

class ApiProviderTest extends TestCase
{
    use CreatesMarketplace;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::flush();
    }

    private function tokenFor(User $user, string $token = 'provider-token'): User
    {
        $user->update(['api_token' => $token]);

        return $user;
    }

    public function test_a_cook_can_load_their_provider_dashboard(): void
    {
        $cook = $this->tokenFor($this->makeProvider('cook'));

        $this->withToken('provider-token')
            ->getJson('/api/v1/provider/dashboard')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['pending_orders', 'today_earnings', 'chart']]);
    }

    public function test_a_cook_can_create_a_menu_add_a_dish_and_publish_it(): void
    {
        $cook = $this->tokenFor($this->makeProvider('cook'));

        $created = $this->withToken('provider-token')->postJson('/api/v1/provider/menus', [
            'menu_date' => today()->toDateString(),
            'meal_period' => 'lunch',
            'title' => 'Sunday special',
        ])->assertCreated()->json('data.menu');

        $menuId = $created['id'];

        $item = $this->withToken('provider-token')->postJson("/api/v1/provider/menus/{$menuId}/items", [
            'name' => 'Mutton Kosha',
            'price' => 250,
            'available_quantity' => 10,
        ])->assertCreated()->json('data.item');

        $this->assertSame('Mutton Kosha', $item['name']);

        $this->withToken('provider-token')
            ->postJson("/api/v1/provider/menus/{$menuId}/publish")
            ->assertOk()
            ->assertJsonPath('data.menu.is_published', true);

        $this->assertTrue(Menu::find($menuId)->is_published);
    }

    public function test_a_provider_cannot_edit_another_providers_menu(): void
    {
        $this->tokenFor($this->makeProvider('cook'));
        $other = $this->makeProvider('cook');
        $otherMenu = Menu::create([
            'user_id' => $other->id,
            'menu_date' => today()->toDateString(),
            'meal_period' => 'lunch',
            'title' => 'Not yours',
            'is_published' => false,
        ]);

        $this->withToken('provider-token')
            ->getJson("/api/v1/provider/menus/{$otherMenu->id}")
            ->assertForbidden();
    }

    public function test_a_provider_can_accept_an_order(): void
    {
        $cook = $this->tokenFor($this->makeProvider('cook'));
        $customer = $this->makeCustomer();
        $item = $this->makeMenuItem($cook);

        $order = app(OrderService::class)->createFromCart(
            $customer,
            $this->addressOf($customer),
            [$item->id => 1],
            ['payment_method' => 'cash'],
        );

        $this->withToken('provider-token')
            ->postJson("/api/v1/provider/orders/{$order->id}/accept")
            ->assertOk()
            ->assertJsonPath('data.order.status', 'accepted');

        $this->assertSame(OrderStatus::Accepted, $order->fresh()->status);
    }

    public function test_a_provider_can_view_their_earnings(): void
    {
        $this->tokenFor($this->makeProvider('cook'));

        $this->withToken('provider-token')
            ->getJson('/api/v1/provider/earnings')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['total_earnings', 'today_earnings', 'chart']]);
    }

    public function test_a_customer_cannot_reach_provider_endpoints(): void
    {
        $this->tokenFor($this->makeCustomer());

        $this->withToken('provider-token')
            ->getJson('/api/v1/provider/dashboard')
            ->assertForbidden();
    }

    public function test_a_restaurant_cannot_use_the_cook_only_leave_endpoint(): void
    {
        $this->tokenFor($this->makeProvider('restaurant'));

        $this->withToken('provider-token')
            ->postJson('/api/v1/provider/leaves', [
                'start_date' => today()->toDateString(),
                'end_date' => today()->addDay()->toDateString(),
            ])
            ->assertForbidden();
    }

    public function test_a_cook_can_request_leave(): void
    {
        $this->tokenFor($this->makeProvider('cook'));

        $this->withToken('provider-token')
            ->postJson('/api/v1/provider/leaves', [
                'start_date' => today()->toDateString(),
                'end_date' => today()->addDay()->toDateString(),
                'reason' => 'Family function',
            ])
            ->assertCreated()
            ->assertJsonPath('data.leave.reason', 'Family function');

        $this->assertDatabaseHas('cook_leaves', ['reason' => 'Family function']);
    }
}