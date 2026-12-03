<?php

namespace App\Models;

use App\Support\Enums\MealPeriod;
use App\Support\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    protected $fillable = [
        'subscription_number',
        'customer_id',
        'provider_id',
        'subscription_plan_id',
        'meal_period',
        'start_date',
        'end_date',
        'price_per_meal',
        'delivery_address_id',
        'status',
        'paused_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'meal_period' => MealPeriod::class,
            'status' => SubscriptionStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'price_per_meal' => 'float',
            'paused_at' => 'datetime',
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

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(UserAddress::class, 'delivery_address_id');
    }

    public function meals(): HasMany
    {
        return $this->hasMany(SubscriptionMeal::class)->orderBy('scheduled_date');
    }

    public function pauses(): HasMany
    {
        return $this->hasMany(SubscriptionPause::class);
    }

    public function isActive(): bool
    {
        return $this->status === SubscriptionStatus::Active;
    }
}
