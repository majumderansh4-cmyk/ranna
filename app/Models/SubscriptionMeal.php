<?php

namespace App\Models;

use App\Support\Enums\MealPeriod;
use App\Support\Enums\SubscriptionMealStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionMeal extends Model
{
    protected $fillable = [
        'subscription_id',
        'scheduled_date',
        'meal_period',
        'status',
        'order_id',
        'price',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'meal_period' => MealPeriod::class,
            'status' => SubscriptionMealStatus::class,
            'price' => 'float',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
