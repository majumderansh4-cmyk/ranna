<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryProfile extends Model
{
    protected $fillable = [
        'user_id',
        'vehicle_type',
        'vehicle_number',
        'is_available',
        'current_latitude',
        'current_longitude',
        'rating_avg',
        'rating_count',
        'total_deliveries',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'current_latitude' => 'float',
            'current_longitude' => 'float',
            'rating_avg' => 'float',
            'rating_count' => 'integer',
            'total_deliveries' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
