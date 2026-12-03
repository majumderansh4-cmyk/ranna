<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Review;
use App\Services\LedgerService;
use App\Support\Enums\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private LedgerService $ledger)
    {
    }

    public function index(Request $request): View
    {
        $provider = $request->user();
        $profile = $provider->providerProfile();

        $todayOrders = Order::with(['customer', 'items'])
            ->forProvider($provider->id)
            ->whereDate('scheduled_date', today())
            ->latest()
            ->get();

        $pendingCount = Order::forProvider($provider->id)
            ->where('status', OrderStatus::Pending->value)
            ->count();

        $todayEarnings = $this->ledger->providerEarnings($provider, today()->startOfDay(), today()->endOfDay());
        $monthEarnings = $this->ledger->providerEarnings($provider, now()->startOfMonth(), now());
        $totalEarnings = $this->ledger->providerEarnings($provider);
        $deliveredCount = Order::forProvider($provider->id)->where('status', OrderStatus::Delivered->value)->count();

        $todayMenu = Menu::with('items')
            ->where('user_id', $provider->id)
            ->whereDate('menu_date', today())
            ->first();

        $recentReviews = Review::with('customer')
            ->where('provider_id', $provider->id)
            ->latest()
            ->take(4)
            ->get();

        $chart = collect(range(6, 0))->map(function (int $daysAgo) use ($provider) {
            $date = now()->subDays($daysAgo);

            return [
                'label' => $date->format('D'),
                'orders' => Order::forProvider($provider->id)->whereDate('scheduled_date', $date)->count(),
                'earnings' => $this->ledger->providerEarnings($provider, $date->copy()->startOfDay(), $date->copy()->endOfDay()),
            ];
        });

        return view('provider.dashboard', compact(
            'provider',
            'profile',
            'todayOrders',
            'pendingCount',
            'todayEarnings',
            'monthEarnings',
            'totalEarnings',
            'deliveredCount',
            'todayMenu',
            'recentReviews',
            'chart',
        ));
    }
}
