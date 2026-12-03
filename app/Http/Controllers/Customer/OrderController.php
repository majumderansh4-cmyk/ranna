<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\ReviewService;
use App\Support\Enums\OrderStatus;
use App\Support\Enums\PaymentStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private OrderService $orders,
        private ReviewService $reviews,
    ) {
    }

    public function index(Request $request): View
    {
        $orders = Order::with(['provider.cookProfile', 'provider.restaurantProfile', 'items', 'deliveryAssignment'])
            ->forCustomer($request->user()->id)
            ->latest()
            ->paginate(10);

        return view('customer.orders.index', compact('orders'));
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless((int) $order->customer_id === (int) $request->user()->id, 403);

        $order->load([
            'items',
            'provider.cookProfile',
            'provider.restaurantProfile',
            'address',
            'statusHistories.changedBy',
            'deliveryAssignment.deliveryPartner.deliveryProfile',
            'deliveryAssignment.latestLocation',
            'payments',
            'review',
        ]);

        return view('customer.orders.show', compact('order'));
    }

    public function review(Request $request, Order $order): RedirectResponse
    {
        abort_unless((int) $order->customer_id === (int) $request->user()->id, 403);

        $data = $request->validate([
            'food_rating' => ['required', 'integer', 'min:1', 'max:5'],
            'cook_rating' => ['required', 'integer', 'min:1', 'max:5'],
            'delivery_rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->reviews->create($order, $request->user(), $data);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Thank you! Your review helps our home cooks.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        abort_unless((int) $order->customer_id === (int) $request->user()->id, 403);

        if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::Accepted], true)) {
            return back()->with('error', 'This order can no longer be cancelled. Please contact support.');
        }

        $this->orders->transition($order, OrderStatus::Cancelled, $request->user(), 'Cancelled by customer');

        return back()->with('success', 'Your order has been cancelled.');
    }

    public function tracking(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();
        $assignment = $order->deliveryAssignment()->with('latestLocation')->first();

        $allowed = (int) $user->id === (int) $order->customer_id
            || (int) $user->id === (int) $order->provider_id
            || $user->isAdmin()
            || ($assignment && (int) $assignment->delivery_partner_id === (int) $user->id);

        abort_unless($allowed, 403);

        $location = $assignment?->latestLocation;

        return response()->json([
            'order_id' => $order->id,
            'status' => $order->status->value,
            'label' => $order->status->label(),
            'assignment' => $assignment ? [
                'id' => $assignment->id,
                'status' => $assignment->status->value,
                'label' => $assignment->status->label(),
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

    public function submitUpi(Request $request, Order $order): RedirectResponse
    {
        abort_unless((int) $order->customer_id === (int) $request->user()->id, 403);

        $data = $request->validate([
            'upi_transaction_id' => ['required', 'string', 'max:100'],
        ]);

        $payment = $order->payments()->where('status', PaymentStatus::Pending->value)->latest()->first();

        if (! $payment) {
            return back()->with('error', 'No pending payment found for this order.');
        }

        $payment->update([
            'upi_transaction_id' => $data['upi_transaction_id'],
            'reference' => $data['upi_transaction_id'],
            'notes' => 'UPI reference submitted by customer. Awaiting manual verification.',
        ]);

        return back()->with('success', 'UPI reference submitted. Our team will verify it shortly.');
    }
}
