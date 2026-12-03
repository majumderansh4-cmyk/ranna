<?php

namespace Tests\Feature;

use App\Models\FinancialLedgerEntry;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\OrderService;
use App\Support\Enums\OrderStatus;
use App\Support\Enums\PaymentMethod;
use App\Support\Enums\PaymentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesMarketplace;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use CreatesMarketplace;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::flush();
    }

    public function test_order_totals_are_calculated_on_the_server_and_ignore_client_values(): void
    {
        Setting::set('delivery_fee', 30);
        Setting::set('free_delivery_above', 500);
        Setting::set('platform_fee_percent', 5);

        $customer = $this->makeCustomer();
        $provider = $this->makeProvider();
        $item = $this->makeMenuItem($provider, ['price' => 200]);

        $order = app(OrderService::class)->createFromCart(
            $customer,
            $this->addressOf($customer),
            [$item->id => 2],
            [
                'payment_method' => 'cash',
                'subtotal' => 1,
                'delivery_fee' => 0,
                'platform_fee' => 0,
                'total' => 1,
            ],
        );

        $this->assertSame(400.0, $order->subtotal);
        $this->assertSame(30.0, $order->delivery_fee);
        $this->assertSame(20.0, $order->platform_fee);
        $this->assertSame(450.0, $order->total);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);

        $payment = $order->payments()->firstOrFail();
        $this->assertSame(450.0, $payment->amount);
        $this->assertSame(PaymentMethod::Cash, $payment->method);
        $this->assertSame(PaymentStatus::Pending, $payment->status);

        $this->assertSame(2, $item->fresh()->reserved_quantity);
    }

    public function test_delivery_is_free_when_the_subtotal_crosses_the_threshold(): void
    {
        Setting::set('delivery_fee', 30);
        Setting::set('free_delivery_above', 500);
        Setting::set('platform_fee_percent', 5);

        $customer = $this->makeCustomer();
        $provider = $this->makeProvider();
        $item = $this->makeMenuItem($provider, ['price' => 300]);

        $order = app(OrderService::class)->createFromCart(
            $customer,
            $this->addressOf($customer),
            [$item->id => 2],
            ['payment_method' => 'upi'],
        );

        $this->assertSame(600.0, $order->subtotal);
        $this->assertSame(0.0, $order->delivery_fee);
        $this->assertSame(30.0, $order->platform_fee);
        $this->assertSame(630.0, $order->total);
    }

    public function test_an_order_cannot_mix_two_kitchens(): void
    {
        $customer = $this->makeCustomer();
        $first = $this->makeMenuItem($this->makeProvider());
        $second = $this->makeMenuItem($this->makeProvider());

        $this->expectException(ValidationException::class);

        app(OrderService::class)->createFromCart(
            $customer,
            $this->addressOf($customer),
            [$first->id => 1, $second->id => 1],
            ['payment_method' => 'cash'],
        );
    }

    public function test_an_order_is_rejected_when_the_address_is_outside_the_service_radius(): void
    {
        $customer = $this->makeCustomer(['latitude' => 22.9000, 'longitude' => 88.6000]);
        $provider = $this->makeProvider('cook', [
            'latitude' => 22.5726,
            'longitude' => 88.3639,
            'service_radius_km' => 5,
        ]);
        $item = $this->makeMenuItem($provider);

        try {
            app(OrderService::class)->createFromCart(
                $customer,
                $this->addressOf($customer),
                [$item->id => 1],
                ['payment_method' => 'cash'],
            );

            $this->fail('The order should have been rejected.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('does not deliver', $exception->errors()['address'][0]);
        }

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_an_unverified_provider_cannot_receive_orders(): void
    {
        $customer = $this->makeCustomer();
        $provider = $this->makeProvider('cook', ['is_verified' => false]);
        $item = $this->makeMenuItem($provider);

        try {
            app(OrderService::class)->createFromCart(
                $customer,
                $this->addressOf($customer),
                [$item->id => 1],
                ['payment_method' => 'cash'],
            );

            $this->fail('The order should have been rejected.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('not accepting orders', $exception->errors()['cart'][0]);
        }
    }

    public function test_an_order_cannot_exceed_available_stock(): void
    {
        $customer = $this->makeCustomer();
        $item = $this->makeMenuItem($this->makeProvider(), ['available_quantity' => 3]);

        try {
            app(OrderService::class)->createFromCart(
                $customer,
                $this->addressOf($customer),
                [$item->id => 4],
                ['payment_method' => 'cash'],
            );

            $this->fail('The order should have been rejected.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Only 3 portion(s)', $exception->errors()['cart'][0]);
        }
    }

    public function test_delivering_a_cash_order_marks_it_paid_and_writes_the_ledger_once(): void
    {
        Setting::set('delivery_fee', 30);
        Setting::set('free_delivery_above', 500);
        Setting::set('platform_fee_percent', 5);

        $customer = $this->makeCustomer();
        $provider = $this->makeProvider('cook', ['commission_rate' => 15]);
        $item = $this->makeMenuItem($provider, ['price' => 200]);
        $admin = \App\Models\User::factory()->admin()->create();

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
            OrderStatus::PickedUp,
            OrderStatus::OutForDelivery,
            OrderStatus::Delivered,
        ] as $status) {
            $order = $service->transition($order, $status, $admin);
        }

        $order->refresh();

        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertNotNull($order->delivered_at);

        $payment = $order->payments()->firstOrFail();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertNotNull($payment->paid_at);

        $this->assertDatabaseCount('financial_ledger_entries', 4);

        $providerCredit = FinancialLedgerEntry::where('order_id', $order->id)
            ->where('account', 'cook')
            ->sum('credit');

        $this->assertSame(340.0, (float) $providerCredit);

        // Re-running the settlement must not duplicate financial entries.
        app(OrderService::class)->transition($order, OrderStatus::Delivered, $admin);
        app(\App\Services\LedgerService::class)->recordOrderSettlement($order->fresh());

        $this->assertDatabaseCount('financial_ledger_entries', 4);
    }

    public function test_it_rejects_an_invalid_status_transition(): void
    {
        $customer = $this->makeCustomer();
        $item = $this->makeMenuItem($this->makeProvider());
        $order = app(OrderService::class)->createFromCart(
            $customer,
            $this->addressOf($customer),
            [$item->id => 1],
            ['payment_method' => 'cash'],
        );

        $this->expectException(ValidationException::class);

        app(OrderService::class)->transition($order, OrderStatus::Delivered);
    }

    public function test_a_cancelled_order_can_record_a_cancellation_reason(): void
    {
        $customer = $this->makeCustomer();
        $item = $this->makeMenuItem($this->makeProvider());
        $order = app(OrderService::class)->createFromCart(
            $customer,
            $this->addressOf($customer),
            [$item->id => 1],
            ['payment_method' => 'cash'],
        );

        $order = app(OrderService::class)->transition($order, OrderStatus::Cancelled, $customer, 'Changed my mind');

        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame('Changed my mind', $order->cancellation_reason);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'status' => 'cancelled',
        ]);
        $this->assertSame(0, Payment::where('order_id', $order->id)->where('status', 'paid')->count());
    }
}
