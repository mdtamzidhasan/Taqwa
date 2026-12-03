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

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'bot_protection' => [
        'driver' => env('BOT_PROTECTION_DRIVER', 'honeypot'),
    ],

    /*
    |--------------------------------------------------------------------------
    | bKash Payment Gateway
    |--------------------------------------------------------------------------
    |
    | 'driver' selects the PaymentGatewayContract implementation (bound in
    | AppServiceProvider). 'fake' settles synchronously with no external call
    | — used until the real bKash integration (token exchange, Create/Execute/
    | Query Payment) is built in a later step. The credential keys below are
    | placeholders for that step; nothing here is read yet.
    |
    */

    'bkash' => [
        'driver' => env('BKASH_DRIVER', 'fake'),
        'base_url' => env('BKASH_BASE_URL'),
        'app_key' => env('BKASH_APP_KEY'),
        'app_secret' => env('BKASH_APP_SECRET'),
        'username' => env('BKASH_USERNAME'),
        'password' => env('BKASH_PASSWORD'),
    ],

];
