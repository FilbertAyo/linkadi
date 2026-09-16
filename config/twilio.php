<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Twilio Account
    |--------------------------------------------------------------------------
    | From Twilio Console → Account Info. Never commit the auth token.
    */
    'account_sid' => env('TWILIO_ACCOUNT_SID'),

    'auth_token' => env('TWILIO_AUTH_TOKEN'),

    'api_base_url' => env('TWILIO_API_BASE_URL', 'https://api.twilio.com'),

    /*
    |--------------------------------------------------------------------------
    | Public invite link host
    |--------------------------------------------------------------------------
    | Used inside WhatsApp invitation bodies. Guests cannot open localhost.
    */
    'link_base_url' => env('TWILIO_LINK_BASE_URL', env('BEEM_LINK_BASE_URL', env('APP_URL'))),

    'whatsapp' => [
        'from' => env('TWILIO_WHATSAPP_FROM', 'whatsapp:+14155238886'),
        'messaging_service_sid' => env('TWILIO_MESSAGING_SERVICE_SID'),
        'status_callback' => env('TWILIO_WHATSAPP_STATUS_CALLBACK'),
        'inbound_reply_enabled' => filter_var(env('TWILIO_WHATSAPP_INBOUND_REPLY_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'inbound_reply' => env(
            'TWILIO_WHATSAPP_INBOUND_REPLY',
            'Asante, tumepokea ujumbe wako kwenye Linkadi.'
        ),
        'test_to' => env('TWILIO_WHATSAPP_TEST_TO', '+255783519451'),
        'sandbox_join' => env('TWILIO_WHATSAPP_SANDBOX_JOIN', 'join afraid-but'),
        'sandbox_number' => env('TWILIO_WHATSAPP_SANDBOX_NUMBER', '+1 415 523 8886'),
    ],

];
