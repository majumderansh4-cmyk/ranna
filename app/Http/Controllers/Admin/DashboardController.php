<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FinancialLedgerEntry;
use App\Models\Order;
use App\Models\Review;
use App\Models\Subscription;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\LedgerService;
use App\Support\Enums\OrderStatus;
use App\Support\Enums\SubscriptionStatus;
use App\Support\Enums\TicketStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private LedgerService $ledger)
    {
    }

    public function index(Request $request): View
    {
        $stats = [
            'customers' => User::where('role', 'customer')->count(),
            'providers' => User::whereIn('role', ['cook', 'restaurant'])->count(),
            'delivery' => User::where('role', 'delivery')->count(),
            'orders_today' => Order::whereDate('placed_at', today())->count(),
            'delivered_today' => Order::where('status', OrderStatus::Delivered->value)->whereDate('delivered_at', today())->count(),
            'active_subscriptions' => Subscription::where('status', SubscriptionStatus::Active->value)->count(),
            'open_tickets' => SupportTicket::whereIn('status', [TicketStatus::Open->value, TicketStatus::InProgress->value])->count(),
            'gmv' => (float) Order::where('status', OrderStatus::Delivered->value)->sum('total'),
            'platform_revenue' => $this->ledger->platformRevenue(),
            'pending_verifications' => User::whereIn('role', ['cook', 'restaurant'])
                ->where(function ($query) {
                    $query->whereHas('cookProfile', fn ($q) => $q->where('is_verified', false))
                        ->orWhereHas('restaurantProfile', fn ($q) => $q->where('is_verified', false));
                })->count(),
        ];

        $chart = collect(range(6, 0))->map(function (int $daysAgo) {
            $date = now()->subDays($daysAgo);

            return [
                'label' => $date->format('D'),
                'orders' => Order::whereDate('placed_at', $date)->count(),
                'revenue' => (float) Order::where('status', OrderStatus::Delivered->value)->whereDate('delivered_at', $date)->sum('total'),
                'commission' => (float) FinancialLedgerEntry::where('account', 'platform')->whereDate('created_at', $date)->sum('credit'),
            ];
        });

        $recentOrders = Order::with(['customer', 'provider.cookProfile', 'provider.restaurantProfile'])
            ->latest()
            ->take(8)
            ->get();

        $pendingProviders = User::whereIn('role', ['cook', 'restaurant'])
            ->where(function ($query) {
                $query->whereHas('cookProfile', fn ($q) => $q->where('is_verified', false))
                    ->orWhereHas('restaurantProfile', fn ($q) => $q->where('is_verified', false));
            })
            ->with(['cookProfile', 'restaurantProfile'])
            ->latest()
            ->take(5)
            ->get();

        $topProviders = Order::query()
            ->select('provider_id', DB::raw('COUNT(*) as orders_count'), DB::raw('SUM(total) as revenue'))
            ->where('status', OrderStatus::Delivered->value)
            ->groupBy('provider_id')
            ->orderByDesc('revenue')
            ->take(5)
            ->with(['provider.cookProfile', 'provider.restaurantProfile'])
            ->get();

        return view('admin.dashboard', compact('stats', 'chart', 'recentOrders', 'pendingProviders', 'topProviders'));
    }
}
