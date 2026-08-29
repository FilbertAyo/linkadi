<?php

return [
    'default_country' => env('PHONE_DEFAULT_COUNTRY', 'TZ'),

    'countries' => [
        'TZ' => [
            'calling_code' => '255',
            'e164_prefix' => '+255',
            'mobile_prefixes' => ['6', '7'],
            'national_length' => 9,
        ],
    ],
];
