<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Paid = 'paid';
    case Partial = 'partial';
    case Unpaid = 'unpaid';

    public function label(): string
    {
        return match ($this) {
            self::Paid => 'Paid',
            self::Partial => 'Partial',
            self::Unpaid => 'Unpaid',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Paid => 'bg-green-100 text-green-800',
            self::Partial => 'bg-yellow-100 text-yellow-800',
            self::Unpaid => 'bg-red-100 text-red-800',
        };
    }
}
