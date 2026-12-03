<?php

namespace App\Support\Enums;

enum FoodRequestStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case PriceProposed = 'price_proposed';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';
    case Converted = 'converted';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting cook',
            self::Accepted => 'Accepted',
            self::PriceProposed => 'Price proposed',
            self::Confirmed => 'Confirmed',
            self::Rejected => 'Rejected',
            self::Converted => 'Converted to order',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Accepted, self::PriceProposed => 'info',
            self::Confirmed, self::Converted => 'success',
            self::Rejected, self::Cancelled => 'danger',
        };
    }
}
