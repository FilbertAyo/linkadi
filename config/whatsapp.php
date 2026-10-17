<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Active WhatsApp provider
    |--------------------------------------------------------------------------
    | "meta" uses the Cloud API directly (cheaper). "twilio" keeps the existing
    | Twilio path. Twilio credentials stay in config/twilio.php either way.
    */
    'provider' => env('WHATSAPP_PROVIDER', 'twilio'),

    'meta' => [
        'access_token' => env('META_WHATSAPP_ACCESS_TOKEN'),
        'phone_number_id' => env('META_WHATSAPP_PHONE_NUMBER_ID'),
        'business_account_id' => env('META_WHATSAPP_BUSINESS_ACCOUNT_ID'),
        'app_secret' => env('META_WHATSAPP_APP_SECRET'),
        'webhook_verify_token' => env('META_WHATSAPP_WEBHOOK_VERIFY_TOKEN'),
        'api_version' => env('META_WHATSAPP_API_VERSION', 'v21.0'),
        'api_base_url' => env('META_WHATSAPP_API_BASE_URL', 'https://graph.facebook.com'),
        'inbound_reply_enabled' => filter_var(
            env('META_WHATSAPP_INBOUND_REPLY_ENABLED', false),
            FILTER_VALIDATE_BOOLEAN
        ),
        'inbound_reply' => env(
            'META_WHATSAPP_INBOUND_REPLY',
            'Asante, tumepokea ujumbe wako kwenye Linkadi.'
        ),
    ],

];
