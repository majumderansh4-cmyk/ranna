<?php

namespace App\Models;

use App\Support\Enums\MealPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'name',
        'meal_period',
        'duration_days',
        'meals_per_week',
        'price',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'meal_period' => MealPeriod::class,
            'duration_days' => 'integer',
            'meals_per_week' => 'integer',
            'price' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
