<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CookProfile extends Model
{
    protected $fillable = [
        'user_id',
        'kitchen_name',
        'tagline',
        'bio',
        'cuisine_type',
        'cover_image',
        'rating_avg',
        'rating_count',
        'service_radius_km',
        'latitude',
        'longitude',
        'address',
        'is_verified',
        'is_available',
        'capacity_per_day',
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
            'is_available' => 'boolean',
            'capacity_per_day' => 'integer',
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

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }
}
