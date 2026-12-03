<?php

namespace App\Support\Enums;

enum LedgerAccount: string
{
    case Cook = 'cook';
    case Restaurant = 'restaurant';
    case Delivery = 'delivery';
    case Platform = 'platform';
    case Customer = 'customer';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
