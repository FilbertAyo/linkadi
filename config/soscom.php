<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SOSCOM SMS API Key
    |--------------------------------------------------------------------------
    | From https://sms.soscom.co.tz API keys. Sent as Authorization: Bearer.
    | Never commit a real key.
    */
    'api_key' => env('SOSCOM_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | API Base URL
    |--------------------------------------------------------------------------
    | Send is {base_url}/sms/send. Balance is {base_url}/balance.
    */
    'base_url' => env('SOSCOM_BASE_URL', 'https://sms.soscom.co.tz/api/v1'),

    /*
    |--------------------------------------------------------------------------
    | Sender ID
    |--------------------------------------------------------------------------
    | Linkadi sends only as LINKADI. Other SOSCOM sender IDs on the account
    | are not offered in the admin UI.
    */
    'sender_id' => env('SOSCOM_SENDER_ID', 'LINKADI'),

];
