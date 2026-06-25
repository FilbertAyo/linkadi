<?php

namespace App\Enums;

enum RsvpStatus: string
{
    case Attending = 'attending';
    case NotAttending = 'not_attending';
    case Maybe = 'maybe';

    public function label(): string
    {
        return match ($this) {
            self::Attending => 'Attending',
            self::NotAttending => 'Not Attending',
            self::Maybe => 'Maybe',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Attending => 'bg-green-100 text-green-800',
            self::NotAttending => 'bg-red-100 text-red-800',
            self::Maybe => 'bg-yellow-100 text-yellow-800',
        };
    }
}
