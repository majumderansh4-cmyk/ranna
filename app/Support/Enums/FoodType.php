<?php

namespace App\Support\Enums;

enum FoodType: string
{
    case Veg = 'veg';
    case NonVeg = 'non_veg';
    case Egg = 'egg';

    public function label(): string
    {
        return match ($this) {
            self::Veg => 'Vegetarian',
            self::NonVeg => 'Non-vegetarian',
            self::Egg => 'Contains egg',
        };
    }

    public function dotClass(): string
    {
        return match ($this) {
            self::Veg => 'veg',
            self::NonVeg => 'nonveg',
            self::Egg => 'egg',
        };
    }
}
