<?php

namespace App\Models;

use App\Support\Enums\MealPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    protected $fillable = [
        'user_id',
        'menu_date',
        'meal_period',
        'title',
        'description',
        'cutoff_time',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'menu_date' => 'date',
            'meal_period' => MealPeriod::class,
            'is_published' => 'boolean',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->whereDate('menu_date', '>=', today());
    }

    public function lowestPrice(): ?float
    {
        return $this->items->min('price');
    }

    public function isOrderable(): bool
    {
        if (! $this->is_published) {
            return false;
        }

        if ($this->menu_date->lt(today())) {
            return false;
        }

        if ($this->cutoff_time && $this->menu_date->isToday()) {
            return now()->format('H:i:s') > $this->cutoff_time;
        }

        return true;
    }
}
