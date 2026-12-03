<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\UserAddress;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private CartService $cart,
        private OrderService $orders,
    ) {
    }

    public function index(Request $request): View|RedirectResponse
    {
        $items = $this->cart->items();

        if ($items->isEmpty()) {
            return redirect()->route('customer.cart')->with('error', 'Your cart is empty. Add a home-cooked meal first.');
        }

        $subtotal = $this->cart->subtotal();
        $freeAbove = (float) Setting::get('free_delivery_above', 499);
        $deliveryFee = $freeAbove > 0 && $subtotal >= $freeAbove ? 0.0 : (float) Setting::get('delivery_fee', 25);
        $platformFee = round($subtotal * (float) Setting::get('platform_fee_percent', 5) / 100, 2);
        $addresses = $request->user()->addresses()->orderByDesc('is_default')->get();

        return view('customer.checkout', [
            'items' => $items,
            'provider' => $this->cart->provider(),
            'subtotal' => $subtotal,
            'deliveryFee' => $deliveryFee,
            'platformFee' => $platformFee,
            'total' => round($subtotal + $deliveryFee + $platformFee, 2),
            'addresses' => $addresses,
            'freeAbove' => $freeAbove,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'address_id' => ['required', 'integer'],
            'payment_method' => ['required', 'in:cash,upi'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $address = UserAddress::where('user_id', $request->user()->id)->find($data['address_id']);

        if (! $address) {
            return back()->withErrors(['address_id' => 'Please select a valid delivery address.'])->withInput();
        }

        $quantities = $this->cart->items()
            ->mapWithKeys(fn (array $row) => [$row['item']->id => $row['quantity']])
            ->all();

        try {
            $order = $this->orders->createFromCart($request->user(), $address, $quantities, $data);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        $this->cart->clear();

        return redirect()->route('customer.orders.show', $order)
            ->with('success', "Order {$order->order_number} placed! The kitchen will confirm shortly.");
    }
}
