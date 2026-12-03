<?php

namespace Tests\Feature;

use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesMarketplace;
use Tests\TestCase;

class CartTest extends TestCase
{
    use CreatesMarketplace;
    use RefreshDatabase;

    public function test_a_customer_can_add_menu_items_to_the_cart(): void
    {
        $customer = $this->makeCustomer();
        $item = $this->makeMenuItem($this->makeProvider(), ['price' => 150]);

        $this->actingAs($customer)
            ->postJson(route('customer.cart.add', $item), ['quantity' => 2])
            ->assertOk()
            ->assertJson([
                'added' => true,
                'count' => 2,
                'subtotal' => 300,
            ]);

        $this->assertSame(2, app(CartService::class)->count());
        $this->assertSame(300.0, app(CartService::class)->subtotal());
    }

    public function test_quantity_is_clamped_to_the_remaining_stock(): void
    {
        $customer = $this->makeCustomer();
        $item = $this->makeMenuItem($this->makeProvider(), [
            'available_quantity' => 4,
            'reserved_quantity' => 1,
        ]);

        $this->actingAs($customer)
            ->postJson(route('customer.cart.add', $item), ['quantity' => 99])
            ->assertOk()
            ->assertJson(['count' => 3]);

        $this->assertSame(3, app(CartService::class)->count());
    }

    public function test_adding_an_item_from_another_kitchen_replaces_the_cart(): void
    {
        $customer = $this->makeCustomer();
        $first = $this->makeMenuItem($this->makeProvider());
        $second = $this->makeMenuItem($this->makeProvider(), ['price' => 120]);

        $this->actingAs($customer)->postJson(route('customer.cart.add', $first));
        $this->actingAs($customer)->postJson(route('customer.cart.add', $second));

        $items = app(CartService::class)->items();

        $this->assertCount(1, $items);
        $this->assertSame($second->id, $items->first()['item']->id);
    }

    public function test_updating_to_zero_removes_an_item(): void
    {
        $customer = $this->makeCustomer();
        $item = $this->makeMenuItem($this->makeProvider());

        $this->actingAs($customer)->postJson(route('customer.cart.add', $item), ['quantity' => 2]);

        $this->actingAs($customer)
            ->patch(route('customer.cart.update', $item), ['quantity' => 0])
            ->assertRedirect();

        $this->assertSame(0, app(CartService::class)->count());
        $this->assertCount(0, app(CartService::class)->items());
    }

    public function test_an_unavailable_item_cannot_be_added(): void
    {
        $customer = $this->makeCustomer();
        $item = $this->makeMenuItem($this->makeProvider(), ['is_available' => false]);

        $this->actingAs($customer)
            ->postJson(route('customer.cart.add', $item))
            ->assertStatus(422)
            ->assertJson(['added' => false]);
    }

    public function test_a_guest_cannot_use_the_cart(): void
    {
        $item = $this->makeMenuItem($this->makeProvider());

        $this->post(route('customer.cart.add', $item))
            ->assertRedirect(route('login'));
    }
}
