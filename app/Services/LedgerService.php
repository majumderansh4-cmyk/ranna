<?php

namespace App\Services;

use App\Models\FinancialLedgerEntry;
use App\Models\Order;
use App\Models\User;
use App\Support\Enums\LedgerAccount;
use App\Support\Enums\LedgerType;
use Illuminate\Support\Carbon;

class LedgerService
{
    /**
     * Record immutable double-entry style ledger lines for a delivered order.
     * Safe to call multiple times: existing entries for the order short-circuit.
     */
    public function recordOrderSettlement(Order $order): void
    {
        if (FinancialLedgerEntry::where('order_id', $order->id)->exists()) {
            return;
        }

        $provider = $order->provider;
        $profile = $provider?->providerProfile();
        $commissionRate = (float) ($profile->commission_rate ?? 15);
        $commission = round($order->subtotal * $commissionRate / 100, 2);
        $providerNet = round($order->subtotal - $commission, 2);

        $account = $provider?->isRestaurant() ? LedgerAccount::Restaurant : LedgerAccount::Cook;

        FinancialLedgerEntry::create([
            'order_id' => $order->id,
            'account' => $account,
            'user_id' => $provider?->id,
            'type' => LedgerType::Earning,
            'credit' => $providerNet,
            'debit' => 0,
            'description' => "Food earning for order {$order->order_number}",
        ]);

        FinancialLedgerEntry::create([
            'order_id' => $order->id,
            'account' => LedgerAccount::Platform,
            'type' => LedgerType::Commission,
            'credit' => $commission,
            'debit' => 0,
            'description' => "Platform commission ({$commissionRate}%) for order {$order->order_number}",
        ]);

        if ($order->deliveryAssignment) {
            FinancialLedgerEntry::create([
                'order_id' => $order->id,
                'account' => LedgerAccount::Delivery,
                'user_id' => $order->deliveryAssignment->delivery_partner_id,
                'type' => LedgerType::DeliveryCharge,
                'credit' => (float) $order->delivery_fee,
                'debit' => 0,
                'description' => "Delivery earning for order {$order->order_number}",
            ]);
        } else {
            FinancialLedgerEntry::create([
                'order_id' => $order->id,
                'account' => LedgerAccount::Platform,
                'type' => LedgerType::DeliveryCharge,
                'credit' => (float) $order->delivery_fee,
                'debit' => 0,
                'description' => "Unassigned delivery fee for order {$order->order_number}",
            ]);
        }

        if ((float) $order->platform_fee > 0) {
            FinancialLedgerEntry::create([
                'order_id' => $order->id,
                'account' => LedgerAccount::Platform,
                'type' => LedgerType::Earning,
                'credit' => (float) $order->platform_fee,
                'debit' => 0,
                'description' => "Platform service fee for order {$order->order_number}",
            ]);
        }
    }

    public function recordCompensation(
        User $cook,
        float $amount,
        ?int $orderId = null,
        ?int $subscriptionId = null,
        string $description = 'Replacement cook compensation',
        array $meta = [],
    ): FinancialLedgerEntry {
        return FinancialLedgerEntry::create([
            'order_id' => $orderId,
            'subscription_id' => $subscriptionId,
            'account' => LedgerAccount::Cook,
            'user_id' => $cook->id,
            'type' => LedgerType::Compensation,
            'credit' => $amount,
            'debit' => 0,
            'description' => $description,
            'meta' => $meta,
        ]);
    }

    public function providerEarnings(User $provider, ?Carbon $from = null, ?Carbon $to = null): float
    {
        return (float) FinancialLedgerEntry::query()
            ->where('user_id', $provider->id)
            ->whereIn('account', [LedgerAccount::Cook, LedgerAccount::Restaurant])
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->sum('credit');
    }

    public function deliveryEarnings(User $partner, ?Carbon $from = null, ?Carbon $to = null): float
    {
        return (float) FinancialLedgerEntry::query()
            ->where('user_id', $partner->id)
            ->where('account', LedgerAccount::Delivery)
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->sum('credit');
    }

    public function platformRevenue(?Carbon $from = null, ?Carbon $to = null): float
    {
        return (float) FinancialLedgerEntry::query()
            ->where('account', LedgerAccount::Platform)
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->sum('credit');
    }
}
