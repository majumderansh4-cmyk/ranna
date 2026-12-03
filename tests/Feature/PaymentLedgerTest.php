<?php

namespace Tests\Feature;

use App\Models\FinancialLedgerEntry;
use App\Models\Setting;
use App\Models\User;
use App\Services\LedgerService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Support\Enums\LedgerAccount;
use App\Support\Enums\LedgerType;
use App\Support\Enums\OrderStatus;
use App\Support\Enums\PaymentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesMarketplace;
use Tests\TestCase;

class PaymentLedgerTest extends TestCase
{
    use CreatesMarketplace;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::flush();
    }

    private function order(): \App\Models\Order
    {
        $customer = $this->makeCustomer();
        $item = $this->makeMenuItem($this->makeProvider(), ['price' => 200]);

        return app(OrderService::class)->createFromCart(
            $customer,
            $this->addressOf($customer),
            [$item->id => 2],
            ['payment_method' => 'upi'],
        );
    }

    public function test_a_upi_payment_can_be_verified_by_an_admin(): void
    {
        $order = $this->order();
        $payment = $order->payments()->firstOrFail();
        $admin = User::factory()->admin()->create();

        app(PaymentService::class)->markPaid($payment, $admin, 'UTR-998877');

        $payment->refresh();

        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame($admin->id, $payment->verified_by);
        $this->assertSame('UTR-998877', $payment->reference);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_a_refund_creates_a_compensating_ledger_entry(): void
    {
        $order = $this->order();
        $payment = $order->payments()->firstOrFail();
        $admin = User::factory()->admin()->create();
        app(PaymentService::class)->markPaid($payment, $admin, 'UTR-998877');

        $refund = app(PaymentService::class)->refund($payment->fresh(), 100, 'Cold food', $admin);

        $this->assertSame(100.0, $refund->amount);
        $this->assertSame('processed', $refund->status);

        $entry = FinancialLedgerEntry::where('payment_id', $payment->id)->firstOrFail();

        $this->assertSame(LedgerAccount::Customer, $entry->account);
        $this->assertSame(LedgerType::Refund, $entry->type);
        $this->assertSame(100.0, $entry->debit);
        $this->assertSame(0.0, $entry->credit);
        $this->assertSame(PaymentStatus::PartiallyRefunded, $payment->fresh()->status);
    }

    public function test_refunding_the_balance_marks_the_payment_refunded(): void
    {
        $order = $this->order();
        $payment = $order->payments()->firstOrFail();
        $admin = User::factory()->admin()->create();
        app(PaymentService::class)->markPaid($payment, $admin);

        app(PaymentService::class)->refund($payment->fresh(), 100, 'Partial refund', $admin);
        app(PaymentService::class)->refund($payment->fresh(), (float) $payment->amount, 'Full refund', $admin);

        $this->assertSame(PaymentStatus::Refunded, $payment->fresh()->status);
        $this->assertSame(2, FinancialLedgerEntry::where('payment_id', $payment->id)->count());
    }

    public function test_ledger_earnings_are_attributed_to_the_right_accounts(): void
    {
        $customer = $this->makeCustomer();
        $provider = $this->makeProvider('cook', ['commission_rate' => 10]);
        $item = $this->makeMenuItem($provider, ['price' => 200]);
        $partner = User::factory()->delivery()->create();

        $order = app(OrderService::class)->createFromCart(
            $customer,
            $this->addressOf($customer),
            [$item->id => 2],
            ['payment_method' => 'cash'],
        );

        $service = app(OrderService::class);

        foreach ([
            OrderStatus::Accepted,
            OrderStatus::Preparing,
            OrderStatus::ReadyForPickup,
        ] as $status) {
            $order = $service->transition($order, $status);
        }

        $service->assignDelivery($order, $partner);
        $order = $order->fresh();

        $order = $service->transition($order, OrderStatus::PickedUp);
        $order = $service->transition($order, OrderStatus::OutForDelivery);
        $order = $service->transition($order, OrderStatus::Delivered);

        $ledger = app(LedgerService::class);

        $this->assertSame(360.0, $ledger->providerEarnings($provider));
        $this->assertSame(25.0, $ledger->deliveryEarnings($partner));
        $this->assertSame(60.0, $ledger->platformRevenue());
        $this->assertSame(445.0, (float) FinancialLedgerEntry::sum('credit'));
    }
}
