<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FinancialLedgerEntry;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Settlement;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\LedgerService;
use App\Services\PaymentService;
use App\Support\Enums\LedgerAccount;
use App\Support\Enums\LedgerType;
use App\Support\Enums\OrderStatus;
use App\Support\Enums\PaymentStatus;
use App\Support\Enums\SettlementStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function __construct(
        private PaymentService $payments,
        private LedgerService $ledger,
        private ActivityLogger $activity,
    ) {
    }

    public function payments(Request $request): View
    {
        $payments = Payment::with(['customer', 'order'])
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->query('method'), fn ($query, $method) => $query->where('method', $method))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.finance.payments', compact('payments'));
    }

    public function verifyPayment(Request $request, Payment $payment): RedirectResponse
    {
        $this->payments->markPaid($payment, $request->user(), $request->input('reference'));
        $this->activity->log('payment.verified', "Payment #{$payment->id} verified", $payment);

        return back()->with('success', 'Payment marked as paid.');
    }

    public function refundPayment(Request $request, Payment $payment): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:'.$payment->amount],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $this->payments->refund($payment, (float) $data['amount'], $data['reason'], $request->user());
        $this->activity->log('payment.refunded', "Refund issued for payment #{$payment->id}", $payment);

        return back()->with('success', 'Refund recorded.');
    }

    public function ledger(Request $request): View
    {
        $entries = FinancialLedgerEntry::with(['user', 'order'])
            ->when($request->query('account'), fn ($query, $account) => $query->where('account', $account))
            ->when($request->query('type'), fn ($query, $type) => $query->where('type', $type))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'credit' => (float) FinancialLedgerEntry::when($request->query('account'), fn ($q, $a) => $q->where('account', $a))->sum('credit'),
            'debit' => (float) FinancialLedgerEntry::when($request->query('account'), fn ($q, $a) => $q->where('account', $a))->sum('debit'),
        ];

        return view('admin.finance.ledger', compact('entries', 'totals'));
    }

    public function settlements(Request $request): View
    {
        $settlements = Settlement::with('user')->latest()->paginate(15);

        $users = User::whereIn('role', ['cook', 'restaurant', 'delivery'])
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('admin.finance.settlements', compact('settlements', 'users'));
    }

    public function storeSettlement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ]);

        $user = User::findOrFail($data['user_id']);
        $start = Carbon::parse($data['period_start'])->startOfDay();
        $end = Carbon::parse($data['period_end'])->endOfDay();

        if ($user->isProvider()) {
            $profile = $user->providerProfile();
            $rate = (float) ($profile->commission_rate ?? 15);
            $gross = (float) Order::forProvider($user->id)
                ->where('status', OrderStatus::Delivered->value)
                ->whereBetween('delivered_at', [$start, $end])
                ->sum('subtotal');
            $commission = round($gross * $rate / 100, 2);
            $net = round($gross - $commission, 2);
        } elseif ($user->isDelivery()) {
            $gross = $this->ledger->deliveryEarnings($user, $start, $end);
            $commission = 0.0;
            $net = $gross;
        } else {
            return back()->with('error', 'Only providers and delivery partners can be settled.');
        }

        Settlement::create([
            'user_id' => $user->id,
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
            'gross_amount' => $gross,
            'commission_amount' => $commission,
            'net_amount' => $net,
            'status' => SettlementStatus::Pending,
        ]);

        return back()->with('success', "Settlement created for {$user->name} (₹{$net}).");
    }

    public function paySettlement(Request $request, Settlement $settlement): RedirectResponse
    {
        if ($settlement->status === SettlementStatus::Paid) {
            return back()->with('error', 'This settlement is already paid.');
        }

        $settlement->update([
            'status' => SettlementStatus::Paid,
            'paid_at' => now(),
            'reference' => $request->input('reference'),
        ]);

        $user = $settlement->user;
        $account = $user->isDelivery() ? LedgerAccount::Delivery : ($user->isRestaurant() ? LedgerAccount::Restaurant : LedgerAccount::Cook);

        FinancialLedgerEntry::create([
            'account' => $account,
            'user_id' => $user->id,
            'type' => LedgerType::Adjustment,
            'debit' => $settlement->net_amount,
            'credit' => 0,
            'description' => "Settlement #{$settlement->id} paid for period {$settlement->period_start->toDateString()} – {$settlement->period_end->toDateString()}",
        ]);

        $this->activity->log('settlement.paid', "Settlement #{$settlement->id} paid", $settlement);

        return back()->with('success', 'Settlement marked as paid and recorded in the ledger.');
    }
}
