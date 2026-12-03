<?php

namespace App\Services;

use App\Events\SpecialRequestUpdated;
use App\Models\FoodRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Support\Enums\FoodRequestStatus;
use App\Support\Enums\OrderStatus;
use App\Support\Enums\PaymentMethod;
use App\Support\Enums\PaymentStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FoodRequestService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $customer, array $data): FoodRequest
    {
        $advanceHours = (int) Setting::get('request_advance_hours', 12);
        $requestedAt = Carbon::parse($data['requested_date'].' '.($data['requested_time'] ?? '12:00'));

        if ($requestedAt->lt(now()->addHours($advanceHours))) {
            throw ValidationException::withMessages([
                'requested_date' => "Special requests must be placed at least {$advanceHours} hours in advance.",
            ]);
        }

        $request = DB::transaction(function () use ($customer, $data, $advanceHours) {
            $request = FoodRequest::create([
                'request_number' => 'FR-'.now()->format('ymd').'-'.strtoupper(Str::random(5)),
                'customer_id' => $customer->id,
                'provider_id' => $data['provider_id'] ?? null,
                'meal_period' => $data['meal_period'],
                'requested_date' => $data['requested_date'],
                'requested_time' => $data['requested_time'] ?? null,
                'dish_name' => $data['dish_name'],
                'description' => $data['description'] ?? null,
                'quantity' => $data['quantity'] ?? 1,
                'offered_price' => $data['offered_price'] ?? null,
                'status' => FoodRequestStatus::Pending,
                'advance_hours' => $advanceHours,
                'customer_note' => $data['customer_note'] ?? null,
                'expires_at' => now()->addDays(2),
            ]);

            $request->items()->create([
                'dish_name' => $data['dish_name'],
                'quantity' => $data['quantity'] ?? 1,
                'notes' => $data['customer_note'] ?? null,
            ]);

            return $request;
        });

        event(new SpecialRequestUpdated($request, 'A new special request is waiting for you.'));

        return $request;
    }

    public function accept(FoodRequest $request, User $cook, ?string $note = null): FoodRequest
    {
        $this->ensurePending($request);

        $request->update([
            'provider_id' => $cook->id,
            'status' => FoodRequestStatus::Accepted,
            'cook_note' => $note,
        ]);

        event(new SpecialRequestUpdated($request, 'Your request was accepted by the cook.'));

        return $request;
    }

    public function proposePrice(FoodRequest $request, User $cook, float $price, ?string $note = null): FoodRequest
    {
        $this->ensurePending($request);

        $request->update([
            'provider_id' => $cook->id,
            'status' => FoodRequestStatus::PriceProposed,
            'proposed_price' => $price,
            'cook_note' => $note,
        ]);

        event(new SpecialRequestUpdated($request, 'The cook proposed a price. Please review it.'));

        return $request;
    }

    public function reject(FoodRequest $request, User $cook, ?string $note = null): FoodRequest
    {
        $this->ensurePending($request);

        $request->update([
            'provider_id' => $cook->id,
            'status' => FoodRequestStatus::Rejected,
            'cook_note' => $note,
        ]);

        event(new SpecialRequestUpdated($request, 'The cook could not take this request.'));

        return $request;
    }

    public function confirmAndConvert(FoodRequest $request, User $customer): Order
    {
        if ($request->status !== FoodRequestStatus::PriceProposed && $request->status !== FoodRequestStatus::Accepted) {
            throw ValidationException::withMessages(['request' => 'There is no price to confirm for this request.']);
        }

        $address = $customer->addresses()->default()->first() ?? $customer->addresses()->first();

        if (! $address) {
            throw ValidationException::withMessages(['address' => 'Add a delivery address before confirming this request.']);
        }

        $provider = $request->provider ?? User::find($request->provider_id);

        if (! $provider) {
            throw ValidationException::withMessages(['request' => 'No cook is assigned to this request yet.']);
        }

        $unitPrice = (float) ($request->proposed_price ?? $request->offered_price ?? 0);

        if ($unitPrice <= 0) {
            throw ValidationException::withMessages(['request' => 'A price must be agreed before confirming.']);
        }

        $order = DB::transaction(function () use ($request, $customer, $address, $provider, $unitPrice) {
            $subtotal = round($unitPrice * $request->quantity, 2);
            $deliveryFee = (float) Setting::get('delivery_fee', 25);
            $platformRate = (float) Setting::get('platform_fee_percent', 5);
            $platformFee = round($subtotal * $platformRate / 100, 2);
            $total = round($subtotal + $deliveryFee + $platformFee, 2);

            $order = Order::create([
                'order_number' => 'RB-'.now()->format('ymd').'-'.strtoupper(Str::random(5)),
                'customer_id' => $customer->id,
                'provider_id' => $provider->id,
                'address_id' => $address->id,
                'status' => OrderStatus::Pending,
                'meal_period' => $request->meal_period,
                'scheduled_date' => $request->requested_date,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'platform_fee' => $platformFee,
                'total' => $total,
                'payment_method' => PaymentMethod::Cash,
                'payment_status' => PaymentStatus::Pending,
                'notes' => 'Converted from special request '.$request->request_number,
                'placed_at' => now(),
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'item_name' => $request->dish_name,
                'description' => $request->description,
                'unit_price' => $unitPrice,
                'quantity' => $request->quantity,
                'line_total' => $subtotal,
            ]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => OrderStatus::Pending,
                'note' => 'Special request confirmed',
                'changed_by' => $customer->id,
            ]);

            Payment::create([
                'order_id' => $order->id,
                'customer_id' => $customer->id,
                'amount' => $total,
                'method' => PaymentMethod::Cash,
                'status' => PaymentStatus::Pending,
            ]);

            $request->update([
                'status' => FoodRequestStatus::Converted,
                'final_price' => $unitPrice,
                'order_id' => $order->id,
            ]);

            return $order;
        });

        event(new SpecialRequestUpdated($request->fresh(), 'Your special request is now an order.'));

        return $order;
    }

    private function ensurePending(FoodRequest $request): void
    {
        if (! in_array($request->status, [FoodRequestStatus::Pending, FoodRequestStatus::Accepted], true)) {
            throw ValidationException::withMessages(['request' => 'This request can no longer be changed.']);
        }
    }
}
