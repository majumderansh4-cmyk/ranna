<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FoodRequestItem extends Model
{
    protected $fillable = [
        'food_request_id',
        'dish_name',
        'quantity',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function foodRequest(): BelongsTo
    {
        return $this->belongsTo(FoodRequest::class);
    }
}
