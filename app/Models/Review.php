<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = [
        'order_id',
        'customer_id',
        'provider_id',
        'delivery_partner_id',
        'food_rating',
        'cook_rating',
        'delivery_rating',
        'overall_rating',
        'comment',
    ];

    protected function casts(): array
    {
        return [
            'food_rating' => 'integer',
            'cook_rating' => 'integer',
            'delivery_rating' => 'integer',
            'overall_rating' => 'float',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function deliveryPartner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivery_partner_id');
    }
}
