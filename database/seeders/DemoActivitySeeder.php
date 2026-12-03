<?php

namespace Database\Seeders;

use App\Models\CookLeave;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryLocationLog;
use App\Models\Faq;
use App\Models\FinancialLedgerEntry;
use App\Models\FoodItem;
use App\Models\FoodRequest;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\ReplacementAssignment;
use App\Models\Review;
use App\Models\Settlement;
use App\Models\Subscription;
use App\Models\SubscriptionMeal;
use App\Models\SubscriptionPlan;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\LedgerService;
use App\Services\PaymentService;
use App\Services\ReviewService;
use App\Services\SubscriptionService;
use App\Support\Enums\AssignmentStatus;
use App\Support\Enums\FoodRequestStatus;
use App\Support\Enums\LeaveStatus;
use App\Support\Enums\MealPeriod;
use App\Support\Enums\OrderStatus;
use App\Support\Enums\PaymentMethod;
use App\Support\Enums\PaymentStatus;
use App\Support\Enums\ReplacementStatus;
use App\Support\Enums\SettlementStatus;
use App\Support\Enums\SubscriptionMealStatus;
use App\Support\Enums\TicketPriority;
use App\Support\Enums\TicketStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoActivitySeeder extends Seeder
{
    /** @var array<string, float> */
    private array $prices = [
        'Bengali Thali' => 160,
        'Niramish Thali' => 130,
        'Sunday Special Thali' => 220,
        'Basanti Pulao' => 120,
        'Veg Pulao' => 110,
        'Mutton Biryani' => 260,
        'Chicken Biryani' => 210,
        'Steamed Rice' => 45,
        'Shorshe Ilish' => 320,
        'Doi Katla' => 240,
        'Chingri Malai Curry' => 290,
        'Fish Kalia' => 180,
        'Kosha Mangsho' => 280,
        'Chicken Kosha' => 200,
        'Mutton Curry' => 260,
        'Chicken Rezala' => 220,
        'Aloo Posto' => 80,
        'Cholar Dal' => 70,
        'Begun Bhaja' => 60,
        'Aloo Dum' => 75,
        'Shukto' => 85,
        'Luchi' => 40,
        'Kochuri' => 45,
        'Ghugni' => 55,
        'Radhaballabhi' => 65,
        'Jhalmuri' => 40,
        'Bhapa Doi' => 60,
        'Mishti Doi' => 55,
        'Rosogolla' => 40,
        'Sandesh' => 50,
        'Masala Chai' => 25,
        'Aam Panna' => 45,
        'Lassi' => 60,
    ];

    private LedgerService $ledger;

    private PaymentService $payments;

    private ReviewService $reviews;

    private SubscriptionService $subscriptions;

    public function __construct()
    {
        $this->ledger = app(LedgerService::class);
        $this->payments = app(PaymentService::class);
        $this->reviews = app(ReviewService::class);
        $this->subscriptions = app(SubscriptionService::class);
    }

    public function run(): void
    {
        $this->seedMenus();
        $this->seedOrders();
        $this->seedFoodRequests();
        $this->seedSubscriptions();
        $this->seedLeaves();
        $this->seedTickets();
        $this->seedSettlements();
    }

    private function seedMenus(): void
    {
        $catalog = FoodItem::all()->keyBy('name');

        $menus = [
            'anjali@example.com' => ['Bengali Thali', 'Shorshe Ilish', 'Kosha Mangsho', 'Cholar Dal', 'Begun Bhaja', 'Mishti Doi'],
            'sharmila@example.com' => ['Bengali Thali', 'Doi Katla', 'Chicken Kosha', 'Shukto', 'Aloo Posto', 'Sandesh'],
            'rukmini@example.com' => ['Mutton Biryani', 'Chicken Biryani', 'Kosha Mangsho', 'Basanti Pulao', 'Bhapa Doi', 'Rosogolla'],
            'madhabi@example.com' => ['Bengali Thali', 'Fish Kalia', 'Aloo Posto', 'Cholar Dal', 'Lassi', 'Jhalmuri'],
            'sonartori@example.com' => ['Sunday Special Thali', 'Bengali Thali', 'Veg Pulao', 'Chicken Rezala', 'Mishti Doi', 'Rosogolla'],
            'kosha@example.com' => ['Mutton Biryani', 'Chicken Biryani', 'Kosha Mangsho', 'Chicken Kosha', 'Bhapa Doi', 'Lassi'],
        ];

        foreach ($menus as $email => $dishes) {
            $provider = User::where('email', $email)->firstOrFail();

            for ($day = 0; $day <= 2; $day++) {
                $date = today()->addDays($day);

                foreach ([MealPeriod::Lunch, MealPeriod::Dinner] as $period) {
                    $label = match (true) {
                        $day === 0 => 'Today',
                        $day === 1 => 'Tomorrow',
                        default => $date->format('D, d M'),
                    };

                    $menu = Menu::updateOrCreate(
                        [
                            'user_id' => $provider->id,
                            'menu_date' => $date->toDateString(),
                            'meal_period' => $period->value,
                        ],
                        [
                            'title' => "{$label}'s ".ucfirst($period->value).' menu',
                            'description' => 'Freshly cooked in small batches. Order before the cut-off time.',
                            'cutoff_time' => $period === MealPeriod::Lunch ? '11:00:00' : '18:00:00',
                            'is_published' => true,
                        ],
                    );

                    $offset = ($day + ($period === MealPeriod::Dinner ? 2 : 0)) % count($dishes);

                    foreach (array_slice($dishes, 0, 4) as $index => $dish) {
                        $name = $dishes[($offset + $index) % count($dishes)];

                        MenuItem::updateOrCreate(
                            ['menu_id' => $menu->id, 'name' => $name],
                            [
                                'food_item_id' => $catalog[$name]?->id,
                                'description' => $catalog[$name]?->description,
                                'price' => $this->prices[$name] ?? 100,
                                'available_quantity' => 20,
                                'reserved_quantity' => 0,
                                'is_available' => true,
                            ],
                        );
                    }
                }
            }

            if ($provider->isCook()) {
                for ($day = 0; $day <= 2; $day++) {
                    $date = today()->addDays($day);

                    $menu = Menu::updateOrCreate(
                        [
                            'user_id' => $provider->id,
                            'menu_date' => $date->toDateString(),
                            'meal_period' => MealPeriod::Breakfast->value,
                        ],
                        [
                            'title' => 'Morning luchi, kochuri & chai',
                            'description' => 'A Kolkata-style breakfast, packed hot.',
                            'cutoff_time' => '07:00:00',
                            'is_published' => true,
                        ],
                    );

                    foreach (['Luchi', 'Kochuri', 'Ghugni', 'Masala Chai'] as $dish) {
                        MenuItem::updateOrCreate(
                            ['menu_id' => $menu->id, 'name' => $dish],
                            [
                                'food_item_id' => $catalog[$dish]?->id,
                                'description' => $catalog[$dish]?->description,
                                'price' => $this->prices[$dish] ?? 40,
                                'available_quantity' => 30,
                                'reserved_quantity' => 0,
                                'is_available' => true,
                            ],
                        );
                    }
                }
            }
        }
    }

    private function seedOrders(): void
    {
        $now = now();

        $specs = [
            [
                'number' => 'RB-DEMO-1001',
                'customer' => 'ayesha@example.com',
                'provider' => 'anjali@example.com',
                'partner' => 'bikash@example.com',
                'placed' => $now->copy()->subDays(6)->setTime(13, 20),
                'status' => OrderStatus::Delivered,
                'method' => PaymentMethod::Upi,
                'items' => [['Shorshe Ilish', 1], ['Steamed Rice', 2], ['Mishti Doi', 1]],
                'review' => [5, 5, 5, 'The ilish was unreal — exactly like home. Delivery was quick and the packaging was neat.'],
            ],
            [
                'number' => 'RB-DEMO-1002',
                'customer' => 'sourav@example.com',
                'provider' => 'sonartori@example.com',
                'partner' => 'rahul@example.com',
                'placed' => $now->copy()->subDays(5)->setTime(13, 5),
                'status' => OrderStatus::Delivered,
                'method' => PaymentMethod::Cash,
                'items' => [['Sunday Special Thali', 1], ['Rosogolla', 2]],
                'review' => [4, 5, 4, 'Generous thali and the mangsho was tender. Would order again.'],
            ],
            [
                'number' => 'RB-DEMO-1003',
                'customer' => 'priyanka@example.com',
                'provider' => 'sharmila@example.com',
                'partner' => 'tanmoy@example.com',
                'placed' => $now->copy()->subDays(4)->setTime(19, 40),
                'status' => OrderStatus::Delivered,
                'method' => PaymentMethod::Upi,
                'items' => [['Doi Katla', 1], ['Steamed Rice', 1], ['Shukto', 1], ['Sandesh', 2]],
                'review' => [5, 5, 5, 'The doi katla tasted like a Sunday lunch at my grandmother’s house.'],
            ],
            [
                'number' => 'RB-DEMO-1004',
                'customer' => 'rittika@example.com',
                'provider' => 'rukmini@example.com',
                'partner' => 'bikash@example.com',
                'placed' => $now->copy()->subDays(3)->setTime(13, 30),
                'status' => OrderStatus::Delivered,
                'method' => PaymentMethod::Cash,
                'items' => [['Mutton Biryani', 1], ['Bhapa Doi', 1]],
                'review' => [5, 4, 5, 'Biryani had the perfect potato and the meat was falling apart.'],
            ],
            [
                'number' => 'RB-DEMO-1005',
                'customer' => 'ayesha@example.com',
                'provider' => 'anjali@example.com',
                'partner' => 'rahul@example.com',
                'placed' => $now->copy()->subDays(2)->setTime(13, 15),
                'status' => OrderStatus::Delivered,
                'method' => PaymentMethod::Upi,
                'items' => [['Bengali Thali', 2], ['Chingri Malai Curry', 1]],
                'review' => [5, 5, 5, 'Ordered for two and there was enough for a third person. Lovely prawns.'],
            ],
            [
                'number' => 'RB-DEMO-1006',
                'customer' => 'sourav@example.com',
                'provider' => 'sonartori@example.com',
                'partner' => 'tanmoy@example.com',
                'placed' => $now->copy()->subDay()->setTime(13, 25),
                'status' => OrderStatus::Delivered,
                'method' => PaymentMethod::Cash,
                'items' => [['Bengali Thali', 1], ['Chicken Rezala', 1]],
                'review' => null,
            ],
            [
                'number' => 'RB-DEMO-1007',
                'customer' => 'priyanka@example.com',
                'provider' => 'anjali@example.com',
                'partner' => 'bikash@example.com',
                'placed' => $now->copy()->subHours(3),
                'status' => OrderStatus::Delivered,
                'method' => PaymentMethod::Cash,
                'items' => [['Niramish Thali', 1], ['Cholar Dal', 1], ['Rosogolla', 2]],
                'review' => null,
            ],
            [
                'number' => 'RB-DEMO-1008',
                'customer' => 'rittika@example.com',
                'provider' => 'sharmila@example.com',
                'partner' => 'rahul@example.com',
                'placed' => $now->copy()->subHours(2),
                'status' => OrderStatus::OutForDelivery,
                'method' => PaymentMethod::Upi,
                'items' => [['Chicken Kosha', 1], ['Basanti Pulao', 1], ['Mishti Doi', 1]],
                'review' => null,
            ],
            [
                'number' => 'RB-DEMO-1009',
                'customer' => 'imran@example.com',
                'provider' => 'kosha@example.com',
                'partner' => null,
                'placed' => $now->copy()->subMinutes(95),
                'status' => OrderStatus::Preparing,
                'method' => PaymentMethod::Upi,
                'items' => [['Chicken Biryani', 2], ['Lassi', 2]],
                'review' => null,
            ],
            [
                'number' => 'RB-DEMO-1010',
                'customer' => 'sourav@example.com',
                'provider' => 'anjali@example.com',
                'partner' => null,
                'placed' => $now->copy()->subMinutes(35),
                'status' => OrderStatus::Pending,
                'method' => PaymentMethod::Cash,
                'items' => [['Bengali Thali', 1]],
                'review' => null,
            ],
            [
                'number' => 'RB-DEMO-1011',
                'customer' => 'priyanka@example.com',
                'provider' => 'sonartori@example.com',
                'partner' => null,
                'placed' => $now->copy()->subDay()->setTime(19, 50),
                'status' => OrderStatus::Cancelled,
                'method' => PaymentMethod::Upi,
                'items' => [['Veg Pulao', 1], ['Mishti Doi', 1]],
                'review' => null,
                'cancel_reason' => 'Customer had to travel; requested cancellation before preparation.',
            ],
            [
                'number' => 'RB-DEMO-1012',
                'customer' => 'ayesha@example.com',
                'provider' => 'rukmini@example.com',
                'partner' => 'tanmoy@example.com',
                'placed' => $now->copy()->subMinutes(70),
                'status' => OrderStatus::ReadyForPickup,
                'method' => PaymentMethod::Upi,
                'items' => [['Chicken Biryani', 1], ['Rosogolla', 2]],
                'review' => null,
            ],
        ];

        $admin = User::where('email', 'admin@rannabari.test')->firstOrFail();

        foreach ($specs as $spec) {
            $this->createOrder($spec, $admin);
        }
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    private function createOrder(array $spec, User $admin): void
    {
        $customer = User::where('email', $spec['customer'])->firstOrFail();
        $provider = User::where('email', $spec['provider'])->firstOrFail();
        $partner = $spec['partner'] ? User::where('email', $spec['partner'])->firstOrFail() : null;
        $address = $customer->addresses()->where('is_default', true)->first()
            ?? $customer->addresses()->firstOrFail();

        /** @var Carbon $placed */
        $placed = $spec['placed'];
        $status = $spec['status'];

        $subtotal = 0.0;
        $lines = [];

        foreach ($spec['items'] as [$name, $quantity]) {
            $price = $this->prices[$name] ?? 100;
            $foodItem = FoodItem::where('name', $name)->first();
            $lineTotal = round($price * $quantity, 2);
            $subtotal += $lineTotal;
            $lines[] = [
                'food_item_id' => $foodItem?->id,
                'menu_item_id' => null,
                'item_name' => $name,
                'description' => $foodItem?->description,
                'unit_price' => $price,
                'quantity' => $quantity,
                'line_total' => $lineTotal,
            ];
        }

        $subtotal = round($subtotal, 2);
        $deliveryFee = $subtotal >= 499 ? 0.0 : 25.0;
        $platformFee = round($subtotal * 0.05, 2);
        $total = round($subtotal + $deliveryFee + $platformFee, 2);

        $times = $this->timeline($status, $placed);
        $deliveredAt = $times[OrderStatus::Delivered->value] ?? null;

        $order = Order::updateOrCreate(
            ['order_number' => $spec['number']],
            [
                'customer_id' => $customer->id,
                'provider_id' => $provider->id,
                'address_id' => $address->id,
                'status' => $status,
                'meal_period' => $placed->hour >= 17 ? MealPeriod::Dinner : MealPeriod::Lunch,
                'scheduled_date' => $placed->toDateString(),
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'platform_fee' => $platformFee,
                'total' => $total,
                'payment_method' => $spec['method'],
                'payment_status' => $status === OrderStatus::Delivered || $status === OrderStatus::OutForDelivery
                    ? PaymentStatus::Paid
                    : ($status === OrderStatus::Cancelled ? PaymentStatus::Refunded : PaymentStatus::Pending),
                'notes' => 'Please ring the bell twice.',
                'distance_km' => round(2 + (crc32($spec['number']) % 30) / 10, 1),
                'placed_at' => $placed,
                'accepted_at' => $times[OrderStatus::Accepted->value] ?? null,
                'preparing_at' => $times[OrderStatus::Preparing->value] ?? null,
                'ready_at' => $times[OrderStatus::ReadyForPickup->value] ?? null,
                'picked_up_at' => $times[OrderStatus::PickedUp->value] ?? null,
                'delivered_at' => $deliveredAt,
                'cancelled_at' => $times[OrderStatus::Cancelled->value] ?? null,
                'cancellation_reason' => $spec['cancel_reason'] ?? null,
            ],
        );

        Order::whereKey($order->id)->update([
            'created_at' => $placed,
            'updated_at' => $deliveredAt ?? $placed,
        ]);

        $order->items()->delete();
        foreach ($lines as $line) {
            OrderItem::create(['order_id' => $order->id] + $line);
        }

        $order->statusHistories()->delete();

        foreach ($times as $statusValue => $time) {
            $actor = match ($statusValue) {
                OrderStatus::Pending->value, OrderStatus::Cancelled->value => $customer,
                OrderStatus::PickedUp->value, OrderStatus::Delivered->value => $partner ?? $provider,
                default => $provider,
            };

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => $statusValue,
                'note' => $statusValue === OrderStatus::Cancelled->value
                    ? ($spec['cancel_reason'] ?? 'Order cancelled')
                    : null,
                'changed_by' => $actor?->id,
            ])->update(['created_at' => $time, 'updated_at' => $time]);
        }

        $this->seedPayment($order, $spec, $admin, $placed, $deliveredAt);
        $this->seedAssignment($order, $partner, $spec, $placed, $times);

        if ($status === OrderStatus::Delivered) {
            $this->ledger->recordOrderSettlement(
                $order->fresh(['provider.cookProfile', 'provider.restaurantProfile', 'deliveryAssignment']),
            );

            FinancialLedgerEntry::where('order_id', $order->id)->update([
                'created_at' => $deliveredAt ?? $placed,
            ]);

            if (! empty($spec['review'])) {
                [$foodRating, $cookRating, $deliveryRating, $comment] = $spec['review'];

                $review = $this->reviews->create($order->fresh(), $customer, [
                    'food_rating' => $foodRating,
                    'cook_rating' => $cookRating,
                    'delivery_rating' => $deliveryRating,
                    'comment' => $comment,
                ]);

                Review::whereKey($review->id)->update([
                    'created_at' => ($deliveredAt ?? $placed)->copy()->addMinutes(40),
                    'updated_at' => ($deliveredAt ?? $placed)->copy()->addMinutes(40),
                ]);
            }
        }
    }

    /**
     * @return array<string, Carbon>
     */
    private function timeline(OrderStatus $status, Carbon $placed): array
    {
        $times = [OrderStatus::Pending->value => $placed->copy()];

        $ordered = [
            OrderStatus::Accepted,
            OrderStatus::Preparing,
            OrderStatus::ReadyForPickup,
            OrderStatus::PickedUp,
            OrderStatus::OutForDelivery,
            OrderStatus::Delivered,
        ];

        $currentIndex = array_search($status, $ordered, true);

        if ($status === OrderStatus::Cancelled) {
            $times[OrderStatus::Cancelled->value] = $placed->copy()->addMinutes(40);

            return $times;
        }

        if ($currentIndex === false) {
            return $times;
        }

        $offsets = [
            OrderStatus::Accepted->value => 5,
            OrderStatus::Preparing->value => 15,
            OrderStatus::ReadyForPickup->value => 32,
            OrderStatus::PickedUp->value => 42,
            OrderStatus::OutForDelivery->value => 48,
            OrderStatus::Delivered->value => 68,
        ];

        foreach ($ordered as $index => $value) {
            if ($index > $currentIndex) {
                break;
            }

            $times[$value->value] = $placed->copy()->addMinutes($offsets[$value->value]);
        }

        return $times;
    }

    private function seedPayment(Order $order, array $spec, User $admin, Carbon $placed, ?Carbon $deliveredAt): void
    {
        $order->payments()->delete();

        $isPaid = in_array($order->status, [OrderStatus::Delivered, OrderStatus::OutForDelivery], true);
        $isRefunded = $order->status === OrderStatus::Cancelled;

        $payment = Payment::create([
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'amount' => $order->total,
            'method' => $spec['method'],
            'status' => $isRefunded ? PaymentStatus::Refunded : ($isPaid ? PaymentStatus::Paid : PaymentStatus::Pending),
            'reference' => $isPaid ? 'Settled with kitchen' : null,
            'upi_transaction_id' => $spec['method'] === PaymentMethod::Upi ? 'UPI-'.$order->order_number : null,
            'verified_by' => $isPaid && $spec['method'] === PaymentMethod::Upi ? $admin->id : null,
            'paid_at' => $isPaid ? ($deliveredAt ?? $placed) : null,
            'notes' => $spec['method'] === PaymentMethod::Upi && ! $isPaid && ! $isRefunded
                ? 'Awaiting manual verification of the UPI reference.'
                : null,
        ]);

        Payment::whereKey($payment->id)->update([
            'created_at' => $placed,
            'updated_at' => $placed,
        ]);

        if ($isRefunded) {
            $refund = Refund::create([
                'payment_id' => $payment->id,
                'amount' => $order->total,
                'reason' => 'Order cancelled before the kitchen started cooking.',
                'status' => 'processed',
                'processed_by' => $admin->id,
            ]);

            Refund::whereKey($refund->id)->update([
                'created_at' => $placed->copy()->addMinutes(45),
                'updated_at' => $placed->copy()->addMinutes(45),
            ]);

            FinancialLedgerEntry::create([
                'order_id' => $order->id,
                'payment_id' => $payment->id,
                'account' => \App\Support\Enums\LedgerAccount::Customer,
                'user_id' => $order->customer_id,
                'type' => \App\Support\Enums\LedgerType::Refund,
                'debit' => $order->total,
                'credit' => 0,
                'description' => "Refund for cancelled order {$order->order_number}",
            ])->update(['created_at' => $placed->copy()->addMinutes(45)]);
        }
    }

    /**
     * @param  array<string, mixed>  $spec
     * @param  array<string, Carbon>  $times
     */
    private function seedAssignment(Order $order, ?User $partner, array $spec, Carbon $placed, array $times): void
    {
        $order->deliveryAssignment()->delete();

        if (! $partner) {
            return;
        }

        $assignmentStatus = match ($order->status) {
            OrderStatus::Delivered => AssignmentStatus::Delivered,
            OrderStatus::OutForDelivery, OrderStatus::PickedUp => AssignmentStatus::PickedUp,
            OrderStatus::ReadyForPickup, OrderStatus::Assigned => AssignmentStatus::Offered,
            default => null,
        };

        if (! $assignmentStatus) {
            return;
        }

        $assignment = DeliveryAssignment::create([
            'order_id' => $order->id,
            'delivery_partner_id' => $partner->id,
            'status' => $assignmentStatus,
            'assigned_at' => $times[OrderStatus::ReadyForPickup->value] ?? $placed,
            'accepted_at' => $assignmentStatus === AssignmentStatus::Offered
                ? null
                : ($times[OrderStatus::PickedUp->value] ?? null)?->copy()->subMinutes(4),
            'picked_up_at' => in_array($assignmentStatus, [AssignmentStatus::PickedUp, AssignmentStatus::Delivered], true)
                ? ($times[OrderStatus::PickedUp->value] ?? null)
                : null,
            'delivered_at' => $assignmentStatus === AssignmentStatus::Delivered
                ? ($times[OrderStatus::Delivered->value] ?? null)
                : null,
            'distance_km' => $order->distance_km,
            'earning' => $order->delivery_fee,
        ]);

        if ($assignmentStatus === AssignmentStatus::PickedUp) {
            DeliveryLocationLog::create([
                'delivery_assignment_id' => $assignment->id,
                'delivery_partner_id' => $partner->id,
                'latitude' => 22.5600,
                'longitude' => 88.3690,
                'recorded_at' => now()->subMinutes(8),
            ]);
        }
    }

    private function seedFoodRequests(): void
    {
        $requests = [
            [
                'number' => 'FR-DEMO-2001',
                'customer' => 'ayesha@example.com',
                'provider' => 'anjali@example.com',
                'period' => MealPeriod::Lunch,
                'date' => today()->addDay(),
                'dish' => 'Chingri Malai Curry with Basanti Pulao',
                'description' => 'Please make it mild for two people. Extra prawns if possible.',
                'quantity' => 2,
                'offered' => 420,
                'proposed' => null,
                'final' => null,
                'status' => FoodRequestStatus::Pending,
                'cook_note' => null,
            ],
            [
                'number' => 'FR-DEMO-2002',
                'customer' => 'sourav@example.com',
                'provider' => 'sharmila@example.com',
                'period' => MealPeriod::Dinner,
                'date' => today()->addDays(2),
                'dish' => 'Bhapa Ilish',
                'description' => 'My parents are visiting. Looking for a proper Sunday-style hilsa dinner.',
                'quantity' => 3,
                'offered' => 900,
                'proposed' => 990,
                'final' => null,
                'status' => FoodRequestStatus::PriceProposed,
                'cook_note' => 'Hilsa is running expensive this week. I can do three portions with rice and chutney for ₹990.',
            ],
            [
                'number' => 'FR-DEMO-2003',
                'customer' => 'priyanka@example.com',
                'provider' => 'rukmini@example.com',
                'period' => MealPeriod::Lunch,
                'date' => today()->addDays(3),
                'dish' => 'Mutton Biryani for four',
                'description' => 'Family lunch. Please include four potatoes and four eggs.',
                'quantity' => 4,
                'offered' => 980,
                'proposed' => null,
                'final' => 1040,
                'status' => FoodRequestStatus::Confirmed,
                'cook_note' => 'Confirmed. I will cook a fresh batch at 11 AM.',
            ],
            [
                'number' => 'FR-DEMO-2004',
                'customer' => 'imran@example.com',
                'provider' => 'anjali@example.com',
                'period' => MealPeriod::Dinner,
                'date' => today()->addDays(4),
                'dish' => 'Beef Bhuna',
                'description' => 'Looking for a slow-cooked beef bhuna for six people.',
                'quantity' => 6,
                'offered' => 1200,
                'proposed' => null,
                'final' => null,
                'status' => FoodRequestStatus::Rejected,
                'cook_note' => 'So sorry, I do not cook beef in my kitchen. Happy to make mutton kosha instead.',
            ],
        ];

        foreach ($requests as $request) {
            $customer = User::where('email', $request['customer'])->firstOrFail();
            $provider = User::where('email', $request['provider'])->firstOrFail();

            FoodRequest::updateOrCreate(
                ['request_number' => $request['number']],
                [
                    'customer_id' => $customer->id,
                    'provider_id' => $provider->id,
                    'meal_period' => $request['period'],
                    'requested_date' => $request['date']->toDateString(),
                    'requested_time' => $request['period'] === MealPeriod::Lunch ? '13:00:00' : '20:00:00',
                    'dish_name' => $request['dish'],
                    'description' => $request['description'],
                    'quantity' => $request['quantity'],
                    'offered_price' => $request['offered'],
                    'proposed_price' => $request['proposed'],
                    'final_price' => $request['final'],
                    'status' => $request['status'],
                    'advance_hours' => 12,
                    'customer_note' => 'Please call on arrival.',
                    'cook_note' => $request['cook_note'],
                    'expires_at' => $request['date']->copy()->subHours(12),
                ],
            );
        }
    }

    private function seedSubscriptions(): void
    {
        $specs = [
            ['ayesha@example.com', 'anjali@example.com', 'Daily Bengali Lunch', 'upi', true],
            ['sourav@example.com', 'sonartori@example.com', 'Daily Bengali Dinner', 'cash', false],
            ['priyanka@example.com', 'sharmila@example.com', 'Daily Bengali Lunch', 'cash', false],
        ];

        $admin = User::where('email', 'admin@rannabari.test')->firstOrFail();

        foreach ($specs as [$customerEmail, $providerEmail, $planName, $method, $markPaid]) {
            $customer = User::where('email', $customerEmail)->firstOrFail();
            $provider = User::where('email', $providerEmail)->firstOrFail();
            $plan = SubscriptionPlan::where('name', $planName)->firstOrFail();

            $existing = Subscription::where('customer_id', $customer->id)
                ->where('provider_id', $provider->id)
                ->where('subscription_plan_id', $plan->id)
                ->first();

            if ($existing) {
                continue;
            }

            $subscription = $this->subscriptions->create($customer, [
                'subscription_plan_id' => $plan->id,
                'provider_id' => $provider->id,
                'delivery_address_id' => $customer->addresses()->where('is_default', true)->value('id'),
                'start_date' => today()->toDateString(),
                'payment_method' => $method,
            ]);

            $payment = Payment::where('subscription_id', $subscription->id)->latest('id')->first();

            if ($markPaid && $payment) {
                $this->payments->markPaid($payment, $admin, 'UPI-'.$subscription->subscription_number);
                $payment->update(['upi_transaction_id' => 'UPI-'.$subscription->subscription_number]);
            }

            if ($customerEmail === 'priyanka@example.com') {
                $this->subscriptions->pause(
                    $subscription,
                    today()->addDays(3),
                    today()->addDays(5),
                    'Travelling to my parents for a few days.',
                );
            }
        }
    }

    private function seedLeaves(): void
    {
        $admin = User::where('email', 'admin@rannabari.test')->firstOrFail();
        $anjali = User::where('email', 'anjali@example.com')->firstOrFail();
        $sharmila = User::where('email', 'sharmila@example.com')->firstOrFail();
        $rukmini = User::where('email', 'rukmini@example.com')->firstOrFail();

        $approved = CookLeave::updateOrCreate(
            ['cook_id' => $anjali->id, 'start_date' => today()->addDay()->toDateString()],
            [
                'end_date' => today()->addDay()->toDateString(),
                'reason' => 'Attending a family wedding out of town.',
                'status' => LeaveStatus::Approved,
                'admin_note' => 'Approved. Sharmila will cover tomorrow’s lunch subscriptions.',
                'reviewed_by' => $admin->id,
            ],
        );

        CookLeave::updateOrCreate(
            ['cook_id' => $sharmila->id, 'start_date' => today()->addDays(6)->toDateString()],
            [
                'end_date' => today()->addDays(7)->toDateString(),
                'reason' => 'Doctor’s appointment and rest at home.',
                'status' => LeaveStatus::Pending,
                'reviewed_by' => null,
            ],
        );

        CookLeave::updateOrCreate(
            ['cook_id' => $rukmini->id, 'start_date' => today()->subDays(3)->toDateString()],
            [
                'end_date' => today()->subDays(2)->toDateString(),
                'reason' => 'Kitchen gas line repair.',
                'status' => LeaveStatus::Rejected,
                'admin_note' => 'Rejected because three subscriptions could not be covered at short notice.',
                'reviewed_by' => $admin->id,
            ],
        );

        $meal = SubscriptionMeal::query()
            ->whereHas('subscription', function ($query) use ($anjali) {
                $query->where('provider_id', $anjali->id)->where('status', 'active');
            })
            ->whereDate('scheduled_date', today()->addDay()->toDateString())
            ->where('status', SubscriptionMealStatus::Scheduled->value)
            ->first();

        if (! $meal) {
            return;
        }

        $replacement = ReplacementAssignment::firstOrCreate(
            [
                'cook_leave_id' => $approved->id,
                'subscription_meal_id' => $meal->id,
                'replacement_cook_id' => $sharmila->id,
            ],
            [
                'original_cook_id' => $anjali->id,
                'status' => ReplacementStatus::Accepted,
                'compensation' => 40,
                'note' => 'Assigned by admin as proxy cook.',
            ],
        );

        if ($replacement->wasRecentlyCreated) {
            $this->ledger->recordCompensation(
                $sharmila,
                40,
                null,
                $meal->subscription_id,
                "Proxy cooking compensation for leave #{$approved->id}",
                ['cook_leave_id' => $approved->id, 'meals' => 1],
            );
        }
    }

    private function seedTickets(): void
    {
        $admin = User::where('email', 'admin@rannabari.test')->firstOrFail();
        $ayesha = User::where('email', 'ayesha@example.com')->firstOrFail();
        $sourav = User::where('email', 'sourav@example.com')->firstOrFail();
        $priyanka = User::where('email', 'priyanka@example.com')->firstOrFail();
        $rittika = User::where('email', 'rittika@example.com')->firstOrFail();

        $lateOrder = Order::where('order_number', 'RB-DEMO-1005')->first();
        $upiOrder = Order::where('order_number', 'RB-DEMO-1001')->first();

        $tickets = [
            [
                'number' => 'ST-DEMO-3001',
                'user' => $ayesha,
                'order' => $lateOrder,
                'category' => 'order',
                'subject' => 'Order arrived 25 minutes late',
                'description' => 'The food was lovely but the delivery took much longer than the estimate. I had to leave for a meeting.',
                'priority' => TicketPriority::High,
                'status' => TicketStatus::Open,
                'assigned' => $admin,
                'messages' => [
                    [$ayesha, 'Hi team, the order was marked out for delivery at 1:30 but reached me at 2:05. Could you check what happened?', false],
                    [$admin, 'So sorry, Ayesha. I have flagged this with the delivery partner and the kitchen. As a goodwill gesture we have added a ₹50 credit to your next order.', false],
                    [$admin, 'Internal: partner reported a road closure near Sector 2. No action against the partner.', true],
                ],
            ],
            [
                'number' => 'ST-DEMO-3002',
                'user' => $sourav,
                'order' => $upiOrder,
                'category' => 'payment',
                'subject' => 'UPI payment shows pending',
                'description' => 'I paid via UPI and submitted the reference, but the order still shows payment pending.',
                'priority' => TicketPriority::Medium,
                'status' => TicketStatus::InProgress,
                'assigned' => $admin,
                'messages' => [
                    [$sourav, 'The UPI reference is UPI-RB-DEMO-1001. Please verify it so my order is not held up.', false],
                    [$admin, 'Thanks for the reference. I am checking it with our accounts team and will update you within the hour.', false],
                ],
            ],
            [
                'number' => 'ST-DEMO-3003',
                'user' => $priyanka,
                'order' => null,
                'category' => 'delivery',
                'subject' => 'Delivery partner could not find my building',
                'description' => 'The partner called twice and I guided him, but he left the parcel at the wrong block.',
                'priority' => TicketPriority::Medium,
                'status' => TicketStatus::Resolved,
                'assigned' => $admin,
                'resolved_at' => now()->subDays(2),
                'messages' => [
                    [$priyanka, 'The parcel went to Block B instead of Block A. Luckily my neighbour brought it over.', false],
                    [$admin, 'I have updated the landmark on your saved address and briefed the partner. Sorry for the trouble.', false],
                ],
            ],
            [
                'number' => 'ST-DEMO-3004',
                'user' => $rittika,
                'order' => null,
                'category' => 'account',
                'subject' => 'Please update my phone number',
                'description' => 'I changed my number and want delivery calls to go to the new one.',
                'priority' => TicketPriority::Low,
                'status' => TicketStatus::Closed,
                'assigned' => $admin,
                'resolved_at' => now()->subDays(6),
                'messages' => [
                    [$rittika, 'You can verify the new number from my profile, but please update it on the delivery sheet too.', false],
                    [$admin, 'Done. Your profile and default address now use the new number.', false],
                ],
            ],
        ];

        foreach ($tickets as $ticket) {
            $model = SupportTicket::updateOrCreate(
                ['ticket_number' => $ticket['number']],
                [
                    'user_id' => $ticket['user']->id,
                    'order_id' => $ticket['order']?->id,
                    'category' => $ticket['category'],
                    'subject' => $ticket['subject'],
                    'description' => $ticket['description'],
                    'priority' => $ticket['priority'],
                    'status' => $ticket['status'],
                    'assigned_to' => $ticket['assigned']->id,
                    'resolved_at' => $ticket['resolved_at'] ?? null,
                ],
            );

            $model->messages()->delete();

            foreach ($ticket['messages'] as $index => [$sender, $message, $internal]) {
                $created = now()->subDays(3)->addMinutes($index * 18);

                SupportMessage::create([
                    'support_ticket_id' => $model->id,
                    'sender_id' => $sender->id,
                    'message' => $message,
                    'is_internal' => $internal,
                ])->update(['created_at' => $created, 'updated_at' => $created]);
            }
        }

        // Keep the FAQ relation warm for the next local request.
        Faq::query()->where('is_active', true)->count();
    }

    private function seedSettlements(): void
    {
        $anjali = User::where('email', 'anjali@example.com')->firstOrFail();
        $bikash = User::where('email', 'bikash@example.com')->firstOrFail();

        $start = today()->subDays(7)->startOfDay();
        $end = today()->endOfDay();

        $gross = (float) Order::forProvider($anjali->id)
            ->where('status', OrderStatus::Delivered->value)
            ->whereBetween('delivered_at', [$start, $end])
            ->sum('subtotal');

        $commission = round($gross * 0.15, 2);

        Settlement::updateOrCreate(
            [
                'user_id' => $anjali->id,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
            ],
            [
                'gross_amount' => $gross,
                'commission_amount' => $commission,
                'net_amount' => round($gross - $commission, 2),
                'status' => SettlementStatus::Pending,
            ],
        );

        $deliveryEarning = $this->ledger->deliveryEarnings($bikash, $start, $end);

        $paid = Settlement::updateOrCreate(
            [
                'user_id' => $bikash->id,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
            ],
            [
                'gross_amount' => $deliveryEarning,
                'commission_amount' => 0,
                'net_amount' => $deliveryEarning,
                'status' => SettlementStatus::Paid,
                'paid_at' => now()->subDay(),
                'reference' => 'UTR-DEMO-778812',
            ],
        );

        if ($paid->wasRecentlyCreated && $deliveryEarning > 0) {
            FinancialLedgerEntry::create([
                'account' => \App\Support\Enums\LedgerAccount::Delivery,
                'user_id' => $bikash->id,
                'type' => \App\Support\Enums\LedgerType::Adjustment,
                'debit' => $deliveryEarning,
                'credit' => 0,
                'description' => "Settlement #{$paid->id} paid for period {$start->toDateString()} – {$end->toDateString()}",
            ]);
        }
    }
}
