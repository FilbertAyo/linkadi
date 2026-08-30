<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class LandingCache
{
    public const SAMPLE_DEMO = 'landing.sample-demo';

    public const SHOWCASE_EVENTS = 'landing.showcase-events';

    public static function forget(): void
    {
        Cache::forget(self::SAMPLE_DEMO);
        Cache::forget(self::SHOWCASE_EVENTS);
    }
}
