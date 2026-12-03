<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantProfile extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'description',
        'cuisine',
        'cover_image',
        'address',
        'latitude',
        'longitude',
        'rating_avg',
        'rating_count',
        'service_radius_km',
        'is_verified',
        'is_open',
        'opening_time',
        'closing_time',
        'commission_rate',
    ];

    protected function casts(): array
    {
        return [
            'rating_avg' => 'float',
            'rating_count' => 'integer',
            'service_radius_km' => 'float',
            'latitude' => 'float',
            'longitude' => 'float',
            'is_verified' => 'boolean',
            'is_open' => 'boolean',
            'commission_rate' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('is_verified', true);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('is_open', true);
    }
}
