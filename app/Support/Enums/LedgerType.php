<?php

namespace App\Support\Enums;

enum LedgerType: string
{
    case Earning = 'earning';
    case Commission = 'commission';
    case DeliveryCharge = 'delivery_charge';
    case Refund = 'refund';
    case Compensation = 'compensation';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
