<?php

namespace App\Support\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Upi = 'upi';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash on delivery',
            self::Upi => 'UPI',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Cash => 'bi-cash-coin',
            self::Upi => 'bi-phone',
        };
    }
}
