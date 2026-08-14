<?php

namespace App\Enums;

enum EventStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Active = 'active';
    case Completed = 'completed';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Published => 'Published',
            self::Active => 'Active',
            self::Completed => 'Completed',
            self::Archived => 'Archived',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Draft => 'bg-gray-100 text-gray-800',
            self::Published => 'bg-blue-100 text-blue-800',
            self::Active => 'bg-green-100 text-green-800',
            self::Completed => 'bg-purple-100 text-purple-800',
            self::Archived => 'bg-gray-100 text-gray-600',
        };
    }

    public function isScannable(): bool
    {
        return $this === self::Published || $this === self::Active;
    }
}
