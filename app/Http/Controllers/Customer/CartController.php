<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\Setting;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private CartService $cart)
    {
    }

    public function index(Request $request): View
    {
        $items = $this->cart->items();
        $subtotal = $this->cart->subtotal();
        $freeAbove = (float) Setting::get('free_delivery_above', 499);
        $deliveryFee = $freeAbove > 0 && $subtotal >= $freeAbove
            ? 0.0
            : ($items->isEmpty() ? 0.0 : (float) Setting::get('delivery_fee', 25));
        $platformFee = round($subtotal * (float) Setting::get('platform_fee_percent', 5) / 100, 2);

        return view('customer.cart', [
            'items' => $items,
            'provider' => $this->cart->provider(),
            'subtotal' => $subtotal,
            'deliveryFee' => $deliveryFee,
            'platformFee' => $platformFee,
            'total' => round($subtotal + $deliveryFee + $platformFee, 2),
            'freeAbove' => $freeAbove,
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->get(),
        ]);
    }

    public function add(Request $request, MenuItem $menuItem): RedirectResponse|JsonResponse
    {
        $quantity = max(1, (int) $request->input('quantity', 1));
        $added = $this->cart->add($menuItem, $quantity);

        if ($request->expectsJson()) {
            return response()->json([
                'added' => $added,
                'count' => $this->cart->count(),
                'subtotal' => $this->cart->subtotal(),
                'message' => $added ? "{$menuItem->name} added to your tiffin." : 'This item is no longer available.',
            ], $added ? 200 : 422);
        }

        return back()->with(
            $added ? 'success' : 'error',
            $added ? "{$menuItem->name} added to your cart." : 'This item is no longer available.',
        );
    }

    public function update(Request $request, MenuItem $menuItem): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:50'],
        ]);

        $this->cart->update($menuItem, (int) $validated['quantity']);

        return back()->with('success', 'Cart updated.');
    }

    public function remove(MenuItem $menuItem): RedirectResponse
    {
        $this->cart->remove($menuItem->id);

        return back()->with('success', 'Item removed from your cart.');
    }
}
