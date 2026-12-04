<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OrderController extends ApiController
{
    public function __construct(private OrderService $orders)
    {
    }

    public function index(Request $request)
    {
        $orders = Order::with(['customer', 'provider.cookProfile', 'provider.restaurantProfile', 'deliveryAssignment.deliveryPartner'])
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->query('q'), fn ($query, $search) => $query->where('order_number', 'like', "%{$search}%"))
            ->latest()
            ->paginate(20);

        $partners = User::where('role', 'delivery')->where('status', 'active')->with('deliveryProfile')->get();

        return $this->paginate($orders, [
            'available_partners' => $partners,
        ]);
    }

    public function show(Order $order)
    {
        $order->load([
            'customer',
            'provider.cookProfile',
            'provider.restaurantProfile',
            'items',
            'address',
            'statusHistories',
            'deliveryAssignment.deliveryPartner.deliveryProfile',
            'payments',
            'review',
        ]);

        return $this->success([
            'order' => new \App\Http\Resources\V1\OrderResource($order),
        ]);
    }

    public function assign(Request $request, Order $order)
    {
        $data = $request->validate([
            'delivery_partner_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $partner = User::where('role', 'delivery')->findOrFail($data['delivery_partner_id']);

        try {
            $this->orders->assignDelivery($order, $partner);
        } catch (ValidationException $e) {
            return $this->error($e->errors()[array_key_first($e->errors())][0] ?? 'Unable to assign delivery.', 422);
        }

        return $this->success([
            'order' => new \App\Http\Resources\V1\OrderResource($order->fresh(['deliveryAssignment.deliveryPartner'])),
        ], "Delivery assigned to {$partner->name}.");
    }
}