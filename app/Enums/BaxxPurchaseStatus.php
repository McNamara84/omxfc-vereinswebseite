<?php

namespace App\Enums;

enum BaxxPurchaseStatus: string
{
    case Open = 'open';
    case Reported = 'reported';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Zahlung offen',
            self::Reported => 'Zahlung gemeldet',
            self::Confirmed => 'Gutgeschrieben',
            self::Cancelled => 'Storniert',
            self::Refunded => 'Erstattet',
        };
    }
}
