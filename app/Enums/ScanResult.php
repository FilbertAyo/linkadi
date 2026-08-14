<?php

namespace App\Enums;

enum ScanResult: string
{
    case Valid = 'valid';
    case AlreadyCheckedIn = 'already_checked_in';
    case Invalid = 'invalid';
    case Expired = 'expired';
    case RateLimited = 'rate_limited';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Valid => 'Valid',
            self::AlreadyCheckedIn => 'Already Checked In',
            self::Invalid => 'Invalid',
            self::Expired => 'Expired',
            self::RateLimited => 'Rate Limited',
            self::Closed => 'Closed',
        };
    }
}
