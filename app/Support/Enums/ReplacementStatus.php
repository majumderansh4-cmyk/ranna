<?php

namespace App\Support\Enums;

enum ReplacementStatus: string
{
    case Offered = 'offered';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Completed = 'completed';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Offered => 'warning',
            self::Accepted => 'info',
            self::Declined => 'danger',
            self::Completed => 'success',
        };
    }
}
