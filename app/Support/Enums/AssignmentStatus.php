<?php

namespace App\Support\Enums;

enum AssignmentStatus: string
{
    case Offered = 'offered';
    case Accepted = 'accepted';
    case PickedUp = 'picked_up';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Offered => 'Offered',
            self::Accepted => 'Accepted',
            self::PickedUp => 'Picked up',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Offered => 'warning',
            self::Accepted => 'info',
            self::PickedUp => 'primary',
            self::Delivered => 'success',
            self::Cancelled => 'danger',
        };
    }
}
