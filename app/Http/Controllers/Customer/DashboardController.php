<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Subscription;
use App\Services\CartService;
use App\Services\LocationService;
use App\Support\Enums\OrderStatus;
use App\Support\Enums\SubscriptionStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private CartService $cart,
        private LocationService $locations,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $address = $user->addresses()->default()->first() ?? $user->addresses()->first();

        $activeOrders = Order::with(['provider.cookProfile', 'provider.restaurantProfile', 'items'])
            ->forCustomer($user->id)
            ->whereNotIn('status', [
                OrderStatus::Delivered,
                OrderStatus::Rejected,
                OrderStatus::Cancelled,
                OrderStatus::Refunded,
            ])
            ->latest()
            ->get();

        $recentOrders = Order::with(['provider.cookProfile', 'provider.restaurantProfile'])
            ->forCustomer($user->id)
            ->latest()
            ->take(5)
            ->get();

        $subscriptions = Subscription::with(['plan', 'provider.cookProfile', 'provider.restaurantProfile'])
            ->where('customer_id', $user->id)
            ->where('status', SubscriptionStatus::Active->value)
            ->get();

        $recommended = $this->locations->nearbyProviders(
            $address?->latitude ? (float) $address->latitude : null,
            $address?->longitude ? (float) $address->longitude : null,
        )->take(3);

        return view('customer.dashboard', [
            'activeOrders' => $activeOrders,
            'recentOrders' => $recentOrders,
            'subscriptions' => $subscriptions,
            'recommended' => $recommended,
            'address' => $address,
            'cartCount' => $this->cart->count(),
        ]);
    }
}
