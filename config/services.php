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

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
        'is_sanitized' => true,
        'is_3ds' => true,
        // Email akun demo sementara untuk review Midtrans (skip OTP di perangkat baru, kosongkan setelah disetujui)
        'demo_email' => env('MIDTRANS_DEMO_EMAIL'),
    ],

    'bpd_diy' => [
        'bank_name' => env('BPD_DIY_BANK_NAME', 'Bank BPD DIY'),
        'account_number' => env('BPD_DIY_ACCOUNT_NUMBER', ''),
        'account_name' => env('BPD_DIY_ACCOUNT_NAME', ''),
        'branch' => env('BPD_DIY_BRANCH', 'Cabang Sleman / DIY'),
    ],

    'google' => [
        'maps_api_key'     => env('GOOGLE_MAPS_API_KEY') ?: (env('GOOGLE_MAPS_SERVER_KEY') ?: env('GOOGLE_MAPS_BROWSER_KEY')),
        'maps_browser_key' => env('GOOGLE_MAPS_BROWSER_KEY'),
        'maps_server_key'  => env('GOOGLE_MAPS_SERVER_KEY'),
    ],

    'basecamp' => [
        'name' => env('BASECAMP_NAME'),
        'lat'  => env('BASECAMP_LAT'),
        'lng'  => env('BASECAMP_LNG'),
    ],

];
