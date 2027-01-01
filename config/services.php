<?php

return [

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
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

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        // Boleh lebih dari satu, pisahkan dengan koma: 123456789,987654321
        'chat_id' => env('TELEGRAM_CHAT_ID'),
        // Jeda minimal antar pesan alarm sejenis (detik) agar tidak spam.
        'cooldown' => (int) env('TELEGRAM_COOLDOWN', 120),
    ],

    'whatsapp' => [
        'number' => env('WA_NUMBER'),
    ],

];