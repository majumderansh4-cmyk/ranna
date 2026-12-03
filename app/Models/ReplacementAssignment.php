<?php

namespace App\Models;

use App\Support\Enums\ReplacementStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReplacementAssignment extends Model
{
    protected $fillable = [
        'cook_leave_id',
        'original_cook_id',
        'replacement_cook_id',
        'subscription_meal_id',
        'order_id',
        'status',
        'compensation',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReplacementStatus::class,
            'compensation' => 'float',
        ];
    }

    public function leave(): BelongsTo
    {
        return $this->belongsTo(CookLeave::class, 'cook_leave_id');
    }

    public function originalCook(): BelongsTo
    {
        return $this->belongsTo(User::class, 'original_cook_id');
    }

    public function replacementCook(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replacement_cook_id');
    }

    public function subscriptionMeal(): BelongsTo
    {
        return $this->belongsTo(SubscriptionMeal::class, 'subscription_meal_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
