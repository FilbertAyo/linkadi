<?php

namespace App\Enums;

enum InviteTheme: string
{
    case Burgundy = 'burgundy';
    case IvoryGold = 'ivory_gold';
    case GardenGreen = 'garden_green';
    case MidnightNavy = 'midnight_navy';
    case SoftBlush = 'soft_blush';

    public function label(): string
    {
        return match ($this) {
            self::Burgundy => 'Classic burgundy',
            self::IvoryGold => 'Ivory / gold',
            self::GardenGreen => 'Garden green',
            self::MidnightNavy => 'Midnight navy',
            self::SoftBlush => 'Soft blush',
        };
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    public function swatches(): array
    {
        $tokens = $this->cssVariables();

        return [
            $tokens['--invite-accent'],
            $tokens['--invite-paper'],
            $tokens['--invite-accent-deep'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function cssVariables(): array
    {
        return match ($this) {
            self::Burgundy => [
                '--invite-paper' => '#f6f1ea',
                '--invite-paper-soft' => '#f2efe9',
                '--invite-card' => '#ffffff',
                '--invite-ink' => '#1f2937',
                '--invite-muted' => '#6b7280',
                '--invite-accent' => '#7d0a0a',
                '--invite-accent-deep' => '#4a0b0b',
                '--invite-accent-soft' => '#f3e4e4',
                '--invite-hero-from' => '#7d0a0a',
                '--invite-hero-to' => '#4a0b0b',
                '--invite-hero-media' => '#160808',
                '--invite-envelope-paper' => '#f2efe9',
                '--invite-envelope-flap' => '#ece9e3',
                '--invite-envelope-flap-deep' => '#ddd8cf',
                '--invite-seal-from' => '#ffe7a8',
                '--invite-seal-to' => '#7a4e12',
                '--invite-boot-from' => '#1a0a0a',
                '--invite-boot-mid' => '#2c1010',
                '--invite-boot-to' => '#140808',
                '--invite-boot-ink' => '#f8efe2',
                '--invite-ornament' => '#e8c872',
            ],
            self::IvoryGold => [
                '--invite-paper' => '#f7f1e3',
                '--invite-paper-soft' => '#f3ead6',
                '--invite-card' => '#fffdf7',
                '--invite-ink' => '#2a2118',
                '--invite-muted' => '#6b5e4e',
                '--invite-accent' => '#c4a35a',
                '--invite-accent-deep' => '#8a6d2f',
                '--invite-accent-soft' => '#efe4c4',
                '--invite-hero-from' => '#3d3224',
                '--invite-hero-to' => '#1a140e',
                '--invite-hero-media' => '#1a140e',
                '--invite-envelope-paper' => '#f4ead4',
                '--invite-envelope-flap' => '#efe4c8',
                '--invite-envelope-flap-deep' => '#e0d2a8',
                '--invite-seal-from' => '#f6e7b0',
                '--invite-seal-to' => '#8a6d2f',
                '--invite-boot-from' => '#1c1610',
                '--invite-boot-mid' => '#2e2418',
                '--invite-boot-to' => '#16110c',
                '--invite-boot-ink' => '#f7f1e3',
                '--invite-ornament' => '#d4b76a',
            ],
            self::GardenGreen => [
                '--invite-paper' => '#eef3ea',
                '--invite-paper-soft' => '#e4ebe0',
                '--invite-card' => '#f7faf5',
                '--invite-ink' => '#1a2e20',
                '--invite-muted' => '#4d6356',
                '--invite-accent' => '#3d6b4f',
                '--invite-accent-deep' => '#244033',
                '--invite-accent-soft' => '#d5e4d8',
                '--invite-hero-from' => '#2d4a38',
                '--invite-hero-to' => '#1a2e20',
                '--invite-hero-media' => '#122018',
                '--invite-envelope-paper' => '#e8f0e6',
                '--invite-envelope-flap' => '#dce8d8',
                '--invite-envelope-flap-deep' => '#c5d6c0',
                '--invite-seal-from' => '#8fbf9a',
                '--invite-seal-to' => '#244033',
                '--invite-boot-from' => '#0f1c14',
                '--invite-boot-mid' => '#1a2e20',
                '--invite-boot-to' => '#0c1610',
                '--invite-boot-ink' => '#eef3ea',
                '--invite-ornament' => '#c4d6b0',
            ],
            self::MidnightNavy => [
                '--invite-paper' => '#e8edf3',
                '--invite-paper-soft' => '#dce3ec',
                '--invite-card' => '#f4f7fb',
                '--invite-ink' => '#0b1524',
                '--invite-muted' => '#4a5568',
                '--invite-accent' => '#1e3a5f',
                '--invite-accent-deep' => '#0b1524',
                '--invite-accent-soft' => '#c5d0de',
                '--invite-hero-from' => '#1e3a5f',
                '--invite-hero-to' => '#0b1524',
                '--invite-hero-media' => '#070d16',
                '--invite-envelope-paper' => '#e4eaf1',
                '--invite-envelope-flap' => '#d5dde8',
                '--invite-envelope-flap-deep' => '#b8c4d4',
                '--invite-seal-from' => '#7a93b0',
                '--invite-seal-to' => '#0b1524',
                '--invite-boot-from' => '#070d16',
                '--invite-boot-mid' => '#122033',
                '--invite-boot-to' => '#060a12',
                '--invite-boot-ink' => '#e8edf3',
                '--invite-ornament' => '#9db0c8',
            ],
            self::SoftBlush => [
                '--invite-paper' => '#f8eee9',
                '--invite-paper-soft' => '#f3e4de',
                '--invite-card' => '#fff8f5',
                '--invite-ink' => '#3a2a28',
                '--invite-muted' => '#7a6460',
                '--invite-accent' => '#b76e79',
                '--invite-accent-deep' => '#8a4a54',
                '--invite-accent-soft' => '#f0d6d4',
                '--invite-hero-from' => '#8a4a54',
                '--invite-hero-to' => '#3a2a28',
                '--invite-hero-media' => '#2a1818',
                '--invite-envelope-paper' => '#f6eae5',
                '--invite-envelope-flap' => '#eddcd6',
                '--invite-envelope-flap-deep' => '#e0c8c2',
                '--invite-seal-from' => '#e8b4b8',
                '--invite-seal-to' => '#8a4a54',
                '--invite-boot-from' => '#2a1818',
                '--invite-boot-mid' => '#3a2a28',
                '--invite-boot-to' => '#1f1212',
                '--invite-boot-ink' => '#f8eee9',
                '--invite-ornament' => '#d4a5a5',
            ],
        };
    }

    public static function default(): self
    {
        return self::Burgundy;
    }

    public static function fromSettings(mixed $value): self
    {
        if (is_string($value)) {
            return self::tryFrom($value) ?? self::default();
        }

        return self::default();
    }
}
