<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Beem Africa SMS API Key
    |--------------------------------------------------------------------------
    | From Beem Profile → Authentication. Never commit real keys.
    */
    'api_key' => env('BEEM_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Beem Africa SMS Secret Key
    |--------------------------------------------------------------------------
    | From Beem Profile → Authentication. Use as provided; do not re-encode.
    */
    'secret_key' => env('BEEM_SECRET_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Sender ID
    |--------------------------------------------------------------------------
    | Must match an approved / active sender name on Beem (max 11 chars for
    | alphanumeric IDs).
    */
    'sender_id' => env('BEEM_SENDER_ID', 'Linkadi'),

    /*
    |--------------------------------------------------------------------------
    | Send API Base URL
    |--------------------------------------------------------------------------
    | SMS send endpoint is {base_url}/send
    */
    'base_url' => env('BEEM_BASE_URL', 'https://apisms.beem.africa/v1'),

    /*
    |--------------------------------------------------------------------------
    | Balance / Account URL
    |--------------------------------------------------------------------------
    | Vendor credit balance endpoint (separate from the send API path).
    */
    'balance_url' => env(
        'BEEM_BALANCE_URL',
        'https://apisms.beem.africa/public/v1/vendors/balance'
    ),

    /*
    |--------------------------------------------------------------------------
    | Public link base URL
    |--------------------------------------------------------------------------
    | Host used inside SMS invitation links. Beem's gateway returns HTTP 403
    | if the message body contains localhost / 127.0.0.1. Must be a public
    | URL guests can open (e.g. https://www.linkadi.co.tz).
    */
    'link_base_url' => env('BEEM_LINK_BASE_URL', env('APP_URL')),

];
