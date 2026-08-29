<?php

return [

    /*
    |--------------------------------------------------------------------------
    | bKash Payment Gateway
    |--------------------------------------------------------------------------
    |
    | Credentials for the bKash Tokenized Checkout API. No real credentials
    | should ever be committed — set these via the environment only.
    |
    */

    'base_url' => env('BKASH_BASE_URL'),

    'app_key' => env('BKASH_APP_KEY'),

    'app_secret' => env('BKASH_APP_SECRET'),

    'username' => env('BKASH_USERNAME'),

    'password' => env('BKASH_PASSWORD'),

    'mode' => env('BKASH_MODE', 'sandbox'),

];
