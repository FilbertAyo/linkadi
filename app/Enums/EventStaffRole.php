<?php

namespace App\Enums;

enum EventStaffRole: string
{
    case Manager = 'manager';
    case Scanner = 'scanner';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Manager => 'Event Manager',
            self::Scanner => 'Scanner Staff',
            self::Viewer => 'Viewer',
        };
    }
}
