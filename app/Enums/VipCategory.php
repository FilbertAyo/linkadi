<?php

namespace App\Enums;

enum VipCategory: string
{
    case Parents = 'parents';
    case Sponsors = 'sponsors';
    case Religious = 'religious';
    case Government = 'government';
    case Special = 'special';
    case Family = 'family';

    public function label(): string
    {
        return match ($this) {
            self::Parents => 'Parents',
            self::Sponsors => 'Sponsors',
            self::Religious => 'Religious Leaders',
            self::Government => 'Government Officials',
            self::Special => 'Special Guests',
            self::Family => 'Family',
        };
    }
}
