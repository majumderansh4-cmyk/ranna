<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\FinancialLedgerEntry;
use App\Models\Order;
use App\Models\Settlement;
use App\Services\LedgerService;
use App\Support\Enums\LedgerAccount;
use App\Support\Enums\OrderStatus;
use Illuminate\Http\Request;

class EarningsController extends ApiController
{
    public function __construct(private LedgerService $ledger)
    {
    }

    public function index(Request $request)
    {
        $provider = $request->user();

        $entries = FinancialLedgerEntry::where('user_id', $provider->id)
            ->whereIn('account', [LedgerAccount::Cook->value, LedgerAccount::Restaurant->value])
            ->latest('created_at')
            ->paginate(15);

        $chart = collect(range(13, 0))->map(function (int $daysAgo) use ($provider) {
            $date = now()->subDays($daysAgo);

            return [
                'label' => $date->format('d M'),
                'amount' => $this->ledger->providerEarnings($provider, $date->copy()->startOfDay(), $date->copy()->endOfDay()),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'entries' => $entries->items(),
                'total_earnings' => $this->ledger->providerEarnings($provider),
                'month_earnings' => $this->ledger->providerEarnings($provider, now()->startOfMonth(), now()),
                'today_earnings' => $this->ledger->providerEarnings($provider, today()->startOfDay(), today()->endOfDay()),
                'delivered_orders' => Order::forProvider($provider->id)->where('status', OrderStatus::Delivered->value)->count(),
                'settlements' => Settlement::where('user_id', $provider->id)->latest()->take(5)->get(),
                'chart' => $chart,
            ],
            'meta' => [
                'current_page' => $entries->currentPage(),
                'last_page' => $entries->lastPage(),
                'total' => $entries->total(),
            ],
        ]);
    }
}