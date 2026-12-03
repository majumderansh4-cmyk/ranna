<?php

namespace App\Support\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Customer = 'customer';
    case Cook = 'cook';
    case Restaurant = 'restaurant';
    case Delivery = 'delivery';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Customer => 'Customer',
            self::Cook => 'Home Cook',
            self::Restaurant => 'Restaurant',
            self::Delivery => 'Delivery Partner',
        };
    }

    public function isProvider(): bool
    {
        return in_array($this, [self::Cook, self::Restaurant], true);
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Customer => 'customer.dashboard',
            self::Cook, self::Restaurant => 'provider.dashboard',
            self::Delivery => 'delivery.dashboard',
        };
    }
}
