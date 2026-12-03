<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Services\DeliveryService;
use App\Services\OrderService;
use App\Support\Enums\OrderStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesMarketplace;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use CreatesMarketplace;
    use RefreshDatabase;

    private function order(): Order
    {
        $customer = $this->makeCustomer();
        $item = $this->makeMenuItem($this->makeProvider(), ['price' => 200]);

        return app(OrderService::class)->createFromCart(
            $customer,
            $this->addressOf($customer),
            [$item->id => 1],
            ['payment_method' => 'cash'],
        );
    }

    public function test_the_customer_can_poll_order_tracking(): void
    {
        $order = $this->order();

        $this->actingAs($order->customer)
            ->getJson(route('api.orders.tracking', $order))
            ->assertOk()
            ->assertJsonPath('order_id', $order->id)
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('label', 'Pending')
            ->assertJsonPath('assignment', null)
            ->assertJsonPath('destination.latitude', 22.5726);
    }

    public function test_another_customer_cannot_track_someone_elses_order(): void
    {
        $order = $this->order();
        $stranger = User::factory()->customer()->create();

        $this->actingAs($stranger)
            ->getJson(route('api.orders.tracking', $order))
            ->assertForbidden();
    }

    public function test_an_admin_can_track_any_order(): void
    {
        $order = $this->order();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->getJson(route('api.orders.tracking', $order))
            ->assertOk();
    }

    public function test_the_tracking_payload_includes_the_assigned_partner_and_latest_location(): void
    {
        $order = $this->order();
        $service = app(OrderService::class);

        foreach ([OrderStatus::Accepted, OrderStatus::Preparing, OrderStatus::ReadyForPickup] as $status) {
            $order = $service->transition($order, $status);
        }

        $partner = User::factory()->delivery()->create();
        $assignment = $service->assignDelivery($order, $partner);
        $delivery = app(DeliveryService::class);
        $assignment = $delivery->accept($assignment);
        $delivery->updateLocation($assignment, 22.5800, 88.3700);

        $this->actingAs($order->customer)
            ->getJson(route('api.orders.tracking', $order))
            ->assertOk()
            ->assertJsonPath('assignment.partner', $partner->name)
            ->assertJsonPath('location.latitude', 22.58)
            ->assertJsonPath('location.longitude', 88.37);
    }

    public function test_a_guest_is_redirected_to_login(): void
    {
        $order = $this->order();

        $this->get(route('api.orders.tracking', $order))->assertUnauthorized();
    }
}
