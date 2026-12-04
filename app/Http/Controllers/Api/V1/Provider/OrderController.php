<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\Order;
use App\Services\OrderService;
use App\Support\Enums\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OrderController extends ApiController
{
    public function __construct(private OrderService $orders)
    {
    }

    public function index(Request $request)
    {
        $status = $request->query('status', 'active');

        $orders = Order::with(['customer', 'items', 'address', 'deliveryAssignment.deliveryPartner'])
            ->forProvider($request->user()->id)
            ->when($status === 'active', fn ($query) => $query->whereNotIn('status', [
                OrderStatus::Delivered->value,
                OrderStatus::Rejected->value,
                OrderStatus::Cancelled->value,
                OrderStatus::Refunded->value,
            ]))
            ->when($status === 'completed', fn ($query) => $query->where('status', OrderStatus::Delivered->value))
            ->when($status === 'cancelled', fn ($query) => $query->whereIn('status', [
                OrderStatus::Rejected->value,
                OrderStatus::Cancelled->value,
                OrderStatus::Refunded->value,
            ]))
            ->latest()
            ->paginate(15);

        return $this->paginate($orders, ['status_filter' => $status]);
    }

    public function show(Request $request, Order $order)
    {
        abort_unless((int) $order->provider_id === (int) $request->user()->id, 403);

        $order->load([
            'customer',
            'items',
            'address',
            'statusHistories',
            'deliveryAssignment.deliveryPartner.deliveryProfile',
            'payments',
        ]);

        return $this->success([
            'order' => new \App\Http\Resources\V1\OrderResource($order),
        ]);
    }

    public function transition(Request $request, Order $order, string $action)
    {
        abort_unless((int) $order->provider_id === (int) $request->user()->id, 403);

        $map = [
            'accept' => OrderStatus::Accepted,
            'preparing' => OrderStatus::Preparing,
            'ready' => OrderStatus::ReadyForPickup,
            'reject' => OrderStatus::Rejected,
            'cancel' => OrderStatus::Cancelled,
        ];

        if (! isset($map[$action])) {
            return $this->error('Unknown action.', 404);
        }

        try {
            $this->orders->transition($order, $map[$action], $request->user(), $request->input('note'));
        } catch (ValidationException $e) {
            return $this->error($e->errors()[array_key_first($e->errors())][0] ?? 'Unable to update order.', 422);
        }

        return $this->success([
            'order' => new \App\Http\Resources\V1\OrderResource($order->fresh(['items', 'customer'])),
        ], "Order {$order->order_number} marked as {$map[$action]->label()}.");
    }
}