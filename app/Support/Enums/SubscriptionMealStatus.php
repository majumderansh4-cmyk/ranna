<?php

namespace App\Support\Enums;

enum SubscriptionMealStatus: string
{
    case Scheduled = 'scheduled';
    case Preparing = 'preparing';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Skipped = 'skipped';
    case Paused = 'paused';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Scheduled',
            self::Preparing => 'Preparing',
            self::OutForDelivery => 'Out for delivery',
            self::Delivered => 'Delivered',
            self::Skipped => 'Skipped',
            self::Paused => 'Paused',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Scheduled => 'secondary',
            self::Preparing => 'primary',
            self::OutForDelivery => 'info',
            self::Delivered => 'success',
            self::Skipped, self::Paused => 'warning',
            self::Cancelled => 'danger',
        };
    }
}
