<?php

namespace App\Models;

use App\Support\Enums\FoodRequestStatus;
use App\Support\Enums\MealPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FoodRequest extends Model
{
    protected $fillable = [
        'request_number',
        'customer_id',
        'provider_id',
        'meal_period',
        'requested_date',
        'requested_time',
        'dish_name',
        'description',
        'quantity',
        'offered_price',
        'proposed_price',
        'final_price',
        'status',
        'advance_hours',
        'customer_note',
        'cook_note',
        'order_id',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_date' => 'date',
            'meal_period' => MealPeriod::class,
            'status' => FoodRequestStatus::class,
            'offered_price' => 'float',
            'proposed_price' => 'float',
            'final_price' => 'float',
            'advance_hours' => 'integer',
            'quantity' => 'integer',
            'expires_at' => 'datetime',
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

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(FoodRequestItem::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', FoodRequestStatus::Pending);
    }

    public function price(): ?float
    {
        return $this->final_price ?? $this->proposed_price ?? $this->offered_price;
    }
}
