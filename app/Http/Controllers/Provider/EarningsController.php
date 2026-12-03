<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\FinancialLedgerEntry;
use App\Models\Order;
use App\Models\Settlement;
use App\Services\LedgerService;
use App\Support\Enums\LedgerAccount;
use App\Support\Enums\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EarningsController extends Controller
{
    public function __construct(private LedgerService $ledger)
    {
    }

    public function index(Request $request): View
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

        return view('provider.earnings', [
            'entries' => $entries,
            'totalEarnings' => $this->ledger->providerEarnings($provider),
            'monthEarnings' => $this->ledger->providerEarnings($provider, now()->startOfMonth(), now()),
            'todayEarnings' => $this->ledger->providerEarnings($provider, today()->startOfDay(), today()->endOfDay()),
            'settlements' => Settlement::where('user_id', $provider->id)->latest()->take(5)->get(),
            'deliveredOrders' => Order::forProvider($provider->id)->where('status', OrderStatus::Delivered->value)->count(),
            'chart' => $chart,
        ]);
    }
}
