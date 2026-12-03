<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuItem extends Model
{
    protected $fillable = [
        'menu_id',
        'food_item_id',
        'name',
        'description',
        'price',
        'available_quantity',
        'reserved_quantity',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'float',
            'available_quantity' => 'integer',
            'reserved_quantity' => 'integer',
            'is_available' => 'boolean',
        ];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function foodItem(): BelongsTo
    {
        return $this->belongsTo(FoodItem::class);
    }

    public function remainingQuantity(): int
    {
        return max(0, $this->available_quantity - $this->reserved_quantity);
    }

    public function isOrderable(): bool
    {
        return $this->is_available && $this->remainingQuantity() > 0 && $this->menu->isOrderable();
    }
}
