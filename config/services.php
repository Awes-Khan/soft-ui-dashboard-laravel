<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Partner auth settings for external partner-based login flow
    'partner' => [
        // Pre-shared key used to sign/verify requests (set in .env as PARTNER_PSK)
        'psk' => env('PARTNER_PSK'),
        // Partner identifier sent to the partner service
        'id' => env('PARTNER_ID'),
        // Partner login URL (the controller will build a redirect to this URL)
        'url' => env('PARTNER_URL', 'https://www.ana.net/partner/login'),
    ],
];
