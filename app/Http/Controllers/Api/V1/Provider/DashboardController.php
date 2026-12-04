<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Review;
use App\Services\LedgerService;
use App\Support\Enums\OrderStatus;
use Illuminate\Http\Request;

class DashboardController extends ApiController
{
    public function __construct(private LedgerService $ledger)
    {
    }

    public function index(Request $request)
    {
        $provider = $request->user();
        $profile = $provider->providerProfile();

        $pendingCount = Order::forProvider($provider->id)
            ->where('status', OrderStatus::Pending->value)
            ->count();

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

        return $this->success([
            'profile' => new \App\Http\Resources\V1\ProviderResource($provider),
            'pending_orders' => $pendingCount,
            'delivered_orders' => Order::forProvider($provider->id)->where('status', OrderStatus::Delivered->value)->count(),
            'today_earnings' => $this->ledger->providerEarnings($provider, today()->startOfDay(), today()->endOfDay()),
            'month_earnings' => $this->ledger->providerEarnings($provider, now()->startOfMonth(), now()),
            'total_earnings' => $this->ledger->providerEarnings($provider),
            'today_menu' => $todayMenu ? new \App\Http\Resources\V1\MenuResource($todayMenu) : null,
            'recent_reviews' => \App\Http\Resources\V1\ReviewResource::collection($recentReviews),
            'chart' => $chart,
        ]);
    }
}