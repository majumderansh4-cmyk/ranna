<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Services\DeliveryService;
use App\Services\OrderService;
use App\Support\Enums\AssignmentStatus;
use App\Support\Enums\OrderStatus;
use App\Support\Enums\PaymentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesMarketplace;
use Tests\TestCase;

class DeliveryTest extends TestCase
{
    use CreatesMarketplace;
    use RefreshDatabase;

    private function readyOrder(): Order
    {
        $customer = $this->makeCustomer();
        $item = $this->makeMenuItem($this->makeProvider(), ['price' => 200]);
        $service = app(OrderService::class);

        $order = $service->createFromCart(
            $customer,
            $this->addressOf($customer),
            [$item->id => 2],
            ['payment_method' => 'cash'],
        );

        foreach ([OrderStatus::Accepted, OrderStatus::Preparing, OrderStatus::ReadyForPickup] as $status) {
            $order = $service->transition($order, $status);
        }

        return $order;
    }

    public function test_a_delivery_partner_can_accept_pick_up_and_complete_an_order(): void
    {
        $order = $this->readyOrder();
        $partner = User::factory()->delivery()->create();
        $service = app(DeliveryService::class);

        $assignment = app(OrderService::class)->assignDelivery($order, $partner);

        $this->assertSame(AssignmentStatus::Offered, $assignment->status);
        $this->assertSame(OrderStatus::Assigned, $order->fresh()->status);

        $assignment = $service->accept($assignment);
        $this->assertSame(AssignmentStatus::Accepted, $assignment->status);

        $assignment = $service->pickup($assignment->fresh());
        $this->assertSame(AssignmentStatus::PickedUp, $assignment->status);
        $this->assertSame(OrderStatus::PickedUp, $order->fresh()->status);

        $assignment = $service->complete($assignment->fresh());

        $this->assertSame(AssignmentStatus::Delivered, $assignment->status);
        $this->assertNotNull($assignment->delivered_at);

        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(1, $partner->deliveryProfile->fresh()->total_deliveries);
    }

    public function test_location_updates_are_saved_and_attached_to_the_assignment(): void
    {
        $order = $this->readyOrder();
        $partner = User::factory()->delivery()->create();
        $service = app(DeliveryService::class);
        $assignment = app(OrderService::class)->assignDelivery($order, $partner);
        $assignment = $service->accept($assignment);

        $log = $service->updateLocation($assignment, 22.5800, 88.3700);

        $this->assertSame(22.58, $log->latitude);
        $this->assertSame(88.37, $log->longitude);
        $this->assertSame(22.58, $partner->deliveryProfile->fresh()->current_latitude);
        $this->assertNotNull($assignment->fresh()->latestLocation);
    }

    public function test_location_cannot_be_shared_after_delivery_is_completed(): void
    {
        $order = $this->readyOrder();
        $partner = User::factory()->delivery()->create();
        $service = app(DeliveryService::class);
        $assignment = app(OrderService::class)->assignDelivery($order, $partner);
        $assignment = $service->accept($assignment);
        $assignment = $service->pickup($assignment);
        $assignment = $service->complete($assignment);

        $this->expectException(ValidationException::class);

        $service->updateLocation($assignment->fresh(), 22.58, 88.37);
    }

    public function test_delivery_cannot_be_completed_twice(): void
    {
        $order = $this->readyOrder();
        $partner = User::factory()->delivery()->create();
        $service = app(DeliveryService::class);
        $assignment = app(OrderService::class)->assignDelivery($order, $partner);
        $assignment = $service->accept($assignment);
        $assignment = $service->pickup($assignment);
        $assignment = $service->complete($assignment);

        $this->expectException(ValidationException::class);

        $service->complete($assignment->fresh());
    }
}
