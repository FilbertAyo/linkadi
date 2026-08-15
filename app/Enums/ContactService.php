<?php

namespace App\Enums;

enum ContactService: string
{
    case DigitalCards = 'digital_cards';
    case Events = 'events';

    public function label(): string
    {
        return match ($this) {
            self::DigitalCards => 'Digital Cards',
            self::Events => 'Events',
        };
    }
}
