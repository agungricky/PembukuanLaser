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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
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

    'qpdf' => [
        'path' => env('QPDF_PATH', 'qpdf'),
    ],

    'filegator' => [
        'url' => env('FILEGATOR_URL'),
        'username' => env('FILEGATOR_USERNAME'),
        'password' => env('FILEGATOR_PASSWORD'),
    ],

    'wilayah' => [
        'url' => env('WILAYAH_URL'),
    ],

    'google_sheets' => [
        'webhook_url' => env('GOOGLE_SHEETS_WEBHOOK_URL'),
        'secret' => env('GOOGLE_SHEETS_SECRET'),
        'spreadsheet_url' => env('GOOGLE_SHEETS_URL'),
        'tab' => env('GOOGLE_SHEETS_TAB', 'Sheet1'),
    ],

    'mengantar' => [
        'base_url' => env('MENGANTAR_BASE_URL'),
        'api_key' => env('MENGANTAR_API_KEY'),
        'address_id' => env('MENGANTAR_ADDRESS_ID'),
        'origin_id' => env('MENGANTAR_ORIGIN_ID'),
        'pickup_days' => (int) env('MENGANTAR_PICKUP_DAYS', 2),
        'pickup_time' => env('MENGANTAR_PICKUP_TIME', '15:00'),
        'pickup_volume' => env('MENGANTAR_PICKUP_VOLUME', 'volumeMotor'),
    ],
];
