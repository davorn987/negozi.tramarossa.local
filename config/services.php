<?php

return [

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

    'products_sync' => [
        'url' => env('SYNC_PRODUCTS_URL'),
        'token' => env('SYNC_PRODUCTS_TOKEN'),
        'timeout' => (int) env('SYNC_PRODUCTS_TIMEOUT', 30),
        'verify_ssl' => filter_var(env('SYNC_PRODUCTS_VERIFY_SSL', true), FILTER_VALIDATE_BOOL),
    ],

];