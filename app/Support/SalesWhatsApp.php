<?php

namespace App\Support;

class SalesWhatsApp
{
    public const NUMBER = '255783519451';

    public static function packageRequestUrl(string $packageName, string $price, string $period = '/kadi'): string
    {
        $message = 'Habari Linkadi, ninaomba package ya '.$packageName.' ('.$price.$period.'). Naomba msaada kuandaa tukio langu.';

        return 'https://wa.me/'.self::NUMBER.'?text='.rawurlencode($message);
    }
}
