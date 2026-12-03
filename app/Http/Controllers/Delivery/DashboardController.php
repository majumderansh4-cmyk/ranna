<?php

namespace App\Http\Controllers\Delivery;

use App\Http\Controllers\Controller;
use App\Models\DeliveryAssignment;
use App\Models\FinancialLedgerEntry;
use App\Services\LedgerService;
use App\Support\Enums\AssignmentStatus;
use App\Support\Enums\LedgerAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private LedgerService $ledger)
    {
    }

    public function index(Request $request): View
    {
        $partner = $request->user();
        $profile = $partner->deliveryProfile;

        $activeAssignment = DeliveryAssignment::with(['order.customer', 'order.address', 'order.provider.cookProfile', 'order.provider.restaurantProfile'])
            ->where('delivery_partner_id', $partner->id)
            ->whereIn('status', [AssignmentStatus::Accepted->value, AssignmentStatus::PickedUp->value])
            ->latest()
            ->first();

        $offered = DeliveryAssignment::with(['order.customer', 'order.address', 'order.provider.cookProfile', 'order.provider.restaurantProfile'])
            ->where('delivery_partner_id', $partner->id)
            ->where('status', AssignmentStatus::Offered->value)
            ->latest()
            ->get();

        $completedToday = DeliveryAssignment::where('delivery_partner_id', $partner->id)
            ->where('status', AssignmentStatus::Delivered->value)
            ->whereDate('delivered_at', today())
            ->count();

        $chart = collect(range(6, 0))->map(function (int $daysAgo) use ($partner) {
            $date = now()->subDays($daysAgo);

            return [
                'label' => $date->format('D'),
                'amount' => $this->ledger->deliveryEarnings($partner, $date->copy()->startOfDay(), $date->copy()->endOfDay()),
            ];
        });

        $recent = DeliveryAssignment::with('order')
            ->where('delivery_partner_id', $partner->id)
            ->where('status', AssignmentStatus::Delivered->value)
            ->latest('delivered_at')
            ->take(5)
            ->get();

        return view('delivery.dashboard', [
            'profile' => $profile,
            'activeAssignment' => $activeAssignment,
            'offered' => $offered,
            'completedToday' => $completedToday,
            'todayEarnings' => $this->ledger->deliveryEarnings($partner, today()->startOfDay(), today()->endOfDay()),
            'totalEarnings' => $this->ledger->deliveryEarnings($partner),
            'chart' => $chart,
            'recent' => $recent,
        ]);
    }

    public function toggleAvailability(Request $request): RedirectResponse
    {
        $profile = $request->user()->deliveryProfile()->firstOrCreate([], [
            'vehicle_type' => 'bike',
            'is_available' => false,
        ]);

        $profile->update(['is_available' => ! $profile->is_available]);

        return back()->with('success', $profile->is_available ? 'You are now online and can receive deliveries.' : 'You are offline.');
    }

    public function earnings(Request $request): View
    {
        $partner = $request->user();

        $entries = FinancialLedgerEntry::where('user_id', $partner->id)
            ->where('account', LedgerAccount::Delivery->value)
            ->latest('created_at')
            ->paginate(15);

        return view('delivery.earnings', [
            'entries' => $entries,
            'totalEarnings' => $this->ledger->deliveryEarnings($partner),
            'monthEarnings' => $this->ledger->deliveryEarnings($partner, now()->startOfMonth(), now()),
        ]);
    }
}
