<?php

return [

    /*
    |--------------------------------------------------------------------------
    | ZenoPay API Key
    |--------------------------------------------------------------------------
    | Your ZenoPay API authentication key. Never commit this to version control.
    */
    'api_key' => env('ZENOPAY_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | ZenoPay API URL
    |--------------------------------------------------------------------------
    | ZenoPay mobile money (Tanzania) payment initiation endpoint.
    */
    'api_url' => env('ZENOPAY_API_URL', 'https://zenoapi.com/api/payments/mobile_money_tanzania'),

    /*
    |--------------------------------------------------------------------------
    | ZenoPay Order Status URL
    |--------------------------------------------------------------------------
    | Endpoint to check payment/order status.
    */
    'status_url' => env('ZENOPAY_STATUS_URL', 'https://zenoapi.com/api/payments/order-status'),

    /*
    |--------------------------------------------------------------------------
    | Webhook Path
    |--------------------------------------------------------------------------
    | Path (relative to APP_URL) where ZenoPay will send payment callbacks.
    | Full URL = config('app.url') . config('zenopay.webhook_path')
    */
    'webhook_path' => '/webhooks/zenopay',

];
