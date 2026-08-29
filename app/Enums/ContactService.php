<?php

namespace App\Enums;

enum ContactService: string
{
    case Events = 'events';
    case DigitalCards = 'digital_cards';

    public function label(): string
    {
        return match ($this) {
            self::Events => 'Events',
            self::DigitalCards => 'Digital Cards',
        };
    }
}
