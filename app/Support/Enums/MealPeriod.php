<?php

namespace App\Support\Enums;

enum MealPeriod: string
{
    case Breakfast = 'breakfast';
    case Lunch = 'lunch';
    case Dinner = 'dinner';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Breakfast => 'bi-sunrise',
            self::Lunch => 'bi-sun',
            self::Dinner => 'bi-moon-stars',
        };
    }

    public function timeWindow(): string
    {
        return match ($this) {
            self::Breakfast => '7:00 – 10:00 AM',
            self::Lunch => '12:00 – 3:00 PM',
            self::Dinner => '7:00 – 10:00 PM',
        };
    }
}
