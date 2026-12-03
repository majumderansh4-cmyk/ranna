<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Support\Enums\LedgerAccount;
use App\Support\Enums\LedgerType;
use App\Support\Enums\PaymentMethod;
use App\Support\Enums\PaymentStatus;
use App\Models\FinancialLedgerEntry;

class PaymentService
{
    public function recordForOrder(Order $order, PaymentMethod $method): Payment
    {
        return Payment::create([
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'amount' => $order->total,
            'method' => $method,
            'status' => PaymentStatus::Pending,
        ]);
    }

    public function markPaid(Payment $payment, ?User $verifier = null, ?string $reference = null): Payment
    {
        $payment->update([
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
            'verified_by' => $verifier?->id,
            'reference' => $reference ?? $payment->reference,
        ]);

        if ($payment->order) {
            $payment->order->update(['payment_status' => PaymentStatus::Paid]);
        }

        return $payment;
    }

    public function markFailed(Payment $payment, ?string $note = null): Payment
    {
        $payment->update([
            'status' => PaymentStatus::Failed,
            'notes' => $note ?? $payment->notes,
        ]);

        return $payment;
    }

    public function refund(Payment $payment, float $amount, string $reason, ?User $processor = null): Refund
    {
        $amount = min($amount, (float) $payment->amount);

        $refund = Refund::create([
            'payment_id' => $payment->id,
            'amount' => $amount,
            'reason' => $reason,
            'status' => 'processed',
            'processed_by' => $processor?->id,
        ]);

        $alreadyRefunded = (float) $payment->refunds()->where('status', 'processed')->sum('amount');
        $payment->update([
            'status' => $alreadyRefunded >= (float) $payment->amount
                ? PaymentStatus::Refunded
                : PaymentStatus::PartiallyRefunded,
        ]);

        FinancialLedgerEntry::create([
            'order_id' => $payment->order_id,
            'payment_id' => $payment->id,
            'account' => LedgerAccount::Customer,
            'user_id' => $payment->customer_id,
            'type' => LedgerType::Refund,
            'debit' => $amount,
            'credit' => 0,
            'description' => "Refund for payment #{$payment->id}: {$reason}",
        ]);

        return $refund;
    }
}
