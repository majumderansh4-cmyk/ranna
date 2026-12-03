<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use App\Support\Enums\OrderStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders)
    {
    }

    public function index(Request $request): View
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
            ->paginate(12)
            ->withQueryString();

        return view('provider.orders.index', compact('orders', 'status'));
    }

    public function transition(Request $request, Order $order, string $action): RedirectResponse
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
            abort(404);
        }

        $note = $request->input('note');

        try {
            $this->orders->transition($order, $map[$action], $request->user(), $note);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', "Order {$order->order_number} marked as {$map[$action]->label()}.");
    }
}
