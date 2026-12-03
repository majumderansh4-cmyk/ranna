<?php

namespace App\Services;

use App\Events\DeliveryAssigned as DeliveryAssignedEvent;
use App\Events\OrderStatusUpdated;
use App\Models\DeliveryAssignment;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserAddress;
use App\Support\Enums\OrderStatus;
use App\Support\Enums\PaymentMethod;
use App\Support\Enums\PaymentStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private LocationService $locations,
        private LedgerService $ledger,
        private ActivityLogger $activity,
    ) {
    }

    /**
     * Create an order from a cart of menu item quantities.
     *
     * @param  array<int, int>  $quantities  menu_item_id => quantity
     * @param  array<string, mixed>  $data
     */
    public function createFromCart(User $customer, UserAddress $address, array $quantities, array $data): Order
    {
        $quantities = array_filter($quantities, fn ($quantity) => (int) $quantity > 0);

        if (empty($quantities)) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        $menuItems = MenuItem::with(['menu', 'foodItem'])
            ->whereIn('id', array_keys($quantities))
            ->get();

        if ($menuItems->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'The items in your cart are no longer available.']);
        }

        $providerIds = $menuItems->map(fn (MenuItem $item) => $item->menu->user_id)->unique();

        if ($providerIds->count() > 1) {
            throw ValidationException::withMessages(['cart' => 'An order can only contain food from one kitchen.']);
        }

        $provider = User::findOrFail($providerIds->first());

        if (! $provider->isProvider() || ! $provider->isVerifiedProvider()) {
            throw ValidationException::withMessages(['cart' => 'This kitchen is not accepting orders yet.']);
        }

        foreach ($menuItems as $item) {
            $quantity = (int) $quantities[$item->id];

            if (! $item->isOrderable()) {
                throw ValidationException::withMessages(['cart' => "{$item->name} is no longer available."]);
            }

            if ($quantity > $item->remainingQuantity()) {
                throw ValidationException::withMessages([
                    'cart' => "Only {$item->remainingQuantity()} portion(s) of {$item->name} are left.",
                ]);
            }
        }

        $distance = $address->hasCoordinates()
            ? $this->locations->distanceToProvider($address, $provider)
            : null;

        if ($distance !== null && ! $this->locations->providerDeliversTo($provider, (float) $address->latitude, (float) $address->longitude)) {
            throw ValidationException::withMessages([
                'address' => 'This kitchen does not deliver to the selected address. Please choose another address.',
            ]);
        }

        $subtotal = round($menuItems->sum(fn (MenuItem $item) => $item->price * (int) $quantities[$item->id]), 2);
        $freeAbove = (float) Setting::get('free_delivery_above', 499);
        $deliveryFee = $freeAbove > 0 && $subtotal >= $freeAbove
            ? 0.0
            : (float) Setting::get('delivery_fee', 25);
        $platformRate = (float) Setting::get('platform_fee_percent', 5);
        $platformFee = round($subtotal * $platformRate / 100, 2);
        $total = round($subtotal + $deliveryFee + $platformFee, 2);

        $method = PaymentMethod::from($data['payment_method'] ?? PaymentMethod::Cash->value);
        $firstMenu = $menuItems->first()->menu;

        $order = DB::transaction(function () use ($menuItems, $quantities, $customer, $provider, $address, $data, $subtotal, $deliveryFee, $platformFee, $total, $method, $distance, $firstMenu) {
            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'customer_id' => $customer->id,
                'provider_id' => $provider->id,
                'address_id' => $address->id,
                'status' => OrderStatus::Pending,
                'meal_period' => $firstMenu->meal_period,
                'scheduled_date' => $firstMenu->menu_date,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'platform_fee' => $platformFee,
                'total' => $total,
                'payment_method' => $method,
                'payment_status' => PaymentStatus::Pending,
                'notes' => $data['notes'] ?? null,
                'distance_km' => $distance,
                'placed_at' => now(),
            ]);

            foreach ($menuItems as $item) {
                $quantity = (int) $quantities[$item->id];

                OrderItem::create([
                    'order_id' => $order->id,
                    'food_item_id' => $item->food_item_id,
                    'menu_item_id' => $item->id,
                    'item_name' => $item->name,
                    'description' => $item->description,
                    'unit_price' => $item->price,
                    'quantity' => $quantity,
                    'line_total' => round($item->price * $quantity, 2),
                ]);

                $item->increment('reserved_quantity', $quantity);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => OrderStatus::Pending,
                'note' => 'Order placed by customer',
                'changed_by' => $customer->id,
            ]);

            Payment::create([
                'order_id' => $order->id,
                'customer_id' => $customer->id,
                'amount' => $total,
                'method' => $method,
                'status' => PaymentStatus::Pending,
            ]);

            return $order;
        });

        $this->activity->log('order.created', "Order {$order->order_number} placed", $order, [
            'total' => $total,
        ]);

        event(new OrderStatusUpdated($order, OrderStatus::Pending->value, 'Your order has been placed.'));

        return $order->fresh()->load(['items', 'provider.cookProfile', 'provider.restaurantProfile', 'address', 'deliveryAssignment']);
    }

    public function transition(Order $order, OrderStatus $to, ?User $actor = null, ?string $note = null): Order
    {
        if ($order->status === $to) {
            return $order;
        }

        if (! $order->status->canTransitionTo($to)) {
            throw ValidationException::withMessages([
                'status' => "Cannot change order from {$order->status->label()} to {$to->label()}.",
            ]);
        }

        DB::transaction(function () use ($order, $to, $actor, $note) {
            $order->status = $to;

            $stamp = match ($to) {
                OrderStatus::Accepted => 'accepted_at',
                OrderStatus::Preparing => 'preparing_at',
                OrderStatus::ReadyForPickup => 'ready_at',
                OrderStatus::PickedUp => 'picked_up_at',
                OrderStatus::Delivered => 'delivered_at',
                OrderStatus::Cancelled => 'cancelled_at',
                default => null,
            };

            if ($stamp) {
                $order->{$stamp} = now();
            }

            if ($to === OrderStatus::Cancelled && $note) {
                $order->cancellation_reason = $note;
            }

            $order->save();

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => $to,
                'note' => $note,
                'changed_by' => $actor?->id,
            ]);

            if ($to === OrderStatus::Delivered) {
                if ($order->payment_method === PaymentMethod::Cash) {
                    $order->payment_status = PaymentStatus::Paid;
                    $order->save();

                    $order->payments()
                        ->where('status', PaymentStatus::Pending->value)
                        ->update(['status' => PaymentStatus::Paid->value, 'paid_at' => now()]);
                }

                $this->ledger->recordOrderSettlement($order->fresh(['provider.cookProfile', 'provider.restaurantProfile', 'deliveryAssignment']));
            }
        });

        $this->activity->log('order.status', "Order {$order->order_number} → {$to->label()}", $order, [
            'from' => $order->getOriginal('status'),
        ]);

        event(new OrderStatusUpdated($order->fresh(), $to->value, $note));

        return $order->fresh();
    }

    public function assignDelivery(Order $order, User $partner): DeliveryAssignment
    {
        if (! in_array($order->status, [OrderStatus::ReadyForPickup, OrderStatus::Assigned], true)) {
            throw ValidationException::withMessages([
                'order' => 'The order must be ready for pickup before a delivery partner is assigned.',
            ]);
        }

        $assignment = DeliveryAssignment::updateOrCreate(
            ['order_id' => $order->id],
            [
                'delivery_partner_id' => $partner->id,
                'status' => \App\Support\Enums\AssignmentStatus::Offered,
                'assigned_at' => now(),
                'distance_km' => $order->distance_km,
                'earning' => $order->delivery_fee,
            ],
        );

        if ($order->status !== OrderStatus::Assigned) {
            $this->transition($order, OrderStatus::Assigned, $partner, 'Delivery partner assigned');
        }

        event(new DeliveryAssignedEvent($order->fresh(), $assignment));

        return $assignment;
    }

    public function generateOrderNumber(): string
    {
        do {
            $number = 'RB-'.now()->format('ymd').'-'.strtoupper(Str::random(5));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
