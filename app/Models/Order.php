<?php

namespace App\Models;

use App\Support\Enums\MealPeriod;
use App\Support\Enums\OrderStatus;
use App\Support\Enums\PaymentMethod;
use App\Support\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'customer_id',
        'provider_id',
        'address_id',
        'status',
        'meal_period',
        'scheduled_date',
        'subtotal',
        'delivery_fee',
        'platform_fee',
        'total',
        'payment_method',
        'payment_status',
        'notes',
        'distance_km',
        'placed_at',
        'accepted_at',
        'preparing_at',
        'ready_at',
        'picked_up_at',
        'delivered_at',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'meal_period' => MealPeriod::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'scheduled_date' => 'date',
            'subtotal' => 'float',
            'delivery_fee' => 'float',
            'platform_fee' => 'float',
            'total' => 'float',
            'distance_km' => 'float',
            'placed_at' => 'datetime',
            'accepted_at' => 'datetime',
            'preparing_at' => 'datetime',
            'ready_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(UserAddress::class, 'address_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function deliveryAssignment(): HasOne
    {
        return $this->hasOne(DeliveryAssignment::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotIn('status', [
            OrderStatus::Delivered,
            OrderStatus::Rejected,
            OrderStatus::Cancelled,
            OrderStatus::Refunded,
        ]);
    }

    public function scopeForCustomer(Builder $query, int $customerId): Builder
    {
        return $query->where('customer_id', $customerId);
    }

    public function scopeForProvider(Builder $query, int $providerId): Builder
    {
        return $query->where('provider_id', $providerId);
    }

    public function canBeReviewed(): bool
    {
        return $this->status === OrderStatus::Delivered && ! $this->review()->exists();
    }

    public function timeline(): array
    {
        return [
            OrderStatus::Pending->value => $this->placed_at,
            OrderStatus::Accepted->value => $this->accepted_at,
            OrderStatus::Preparing->value => $this->preparing_at,
            OrderStatus::ReadyForPickup->value => $this->ready_at,
            OrderStatus::PickedUp->value => $this->picked_up_at,
            OrderStatus::Delivered->value => $this->delivered_at,
        ];
    }
}
