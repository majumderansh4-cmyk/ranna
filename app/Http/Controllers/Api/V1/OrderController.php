<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\UserAddress;
use App\Services\OrderService;
use App\Support\Enums\OrderStatus;
use App\Support\Enums\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OrderController extends ApiController
{
    public function __construct(private OrderService $orders)
    {
    }

    public function index(Request $request)
    {
        $orders = Order::with(['items', 'provider.cookProfile', 'provider.restaurantProfile', 'deliveryAssignment'])
            ->where('customer_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return $this->paginate($orders);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'address_id' => ['required', 'integer'],
            'payment_method' => ['required', 'in:cash,upi'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $address = UserAddress::where('user_id', $request->user()->id)->find($data['address_id']);

        if (! $address) {
            return $this->error('Please select a valid delivery address.', 422);
        }

        $quantities = [];
        foreach ($data['items'] as $item) {
            $quantities[$item['menu_item_id']] = (int) $item['quantity'];
        }

        try {
            $order = $this->orders->createFromCart(
                $request->user(),
                $address,
                $quantities,
                [
                    'payment_method' => $data['payment_method'],
                    'notes' => $data['notes'] ?? null,
                ],
            );
        } catch (ValidationException $e) {
            return $this->error($e->errors()[array_key_first($e->errors())][0] ?? 'Unable to place order.', 422);
        }

        $order->load(['items', 'provider.cookProfile', 'provider.restaurantProfile', 'address', 'payments']);

        return $this->success([
            'order' => new \App\Http\Resources\V1\OrderResource($order),
        ], 'Order placed successfully.', 201);
    }

    public function show(Order $order, Request $request)
    {
        abort_unless((int) $order->customer_id === (int) $request->user()->id, 403);

        $order->load([
            'items',
            'provider.cookProfile',
            'provider.restaurantProfile',
            'address',
            'statusHistories',
            'deliveryAssignment.deliveryPartner.deliveryProfile',
            'deliveryAssignment.latestLocation',
            'payments',
            'review',
        ]);

        return $this->success([
            'order' => new \App\Http\Resources\V1\OrderResource($order),
        ]);
    }

    public function cancel(Order $order, Request $request)
    {
        abort_unless((int) $order->customer_id === (int) $request->user()->id, 403);

        if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::Accepted], true)) {
            return $this->error('This order can no longer be cancelled.', 422);
        }

        $this->orders->transition($order, OrderStatus::Cancelled, $request->user(), 'Cancelled by customer via API');

        return $this->success([
            'order' => new \App\Http\Resources\V1\OrderResource($order->fresh()),
        ], 'Order cancelled.');
    }

    public function tracking(Order $order, Request $request)
    {
        $user = $request->user();
        $assignment = $order->deliveryAssignment()->with('latestLocation')->first();

        $allowed = (int) $user->id === (int) $order->customer_id
            || (int) $user->id === (int) $order->provider_id
            || $user->isAdmin()
            || ($assignment && (int) $assignment->delivery_partner_id === (int) $user->id);

        abort_unless($allowed, 403);

        $location = $assignment?->latestLocation;

        return $this->success([
            'order_id' => $order->id,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'assignment' => $assignment ? [
                'id' => $assignment->id,
                'status' => $assignment->status->value,
                'status_label' => $assignment->status->label(),
                'partner' => $assignment->deliveryPartner?->name,
                'phone' => $assignment->deliveryPartner?->phone,
            ] : null,
            'location' => $location ? [
                'latitude' => (float) $location->latitude,
                'longitude' => (float) $location->longitude,
                'recorded_at' => $location->recorded_at?->toIso8601String(),
            ] : null,
            'destination' => [
                'latitude' => $order->address?->latitude,
                'longitude' => $order->address?->longitude,
            ],
        ]);
    }
}
