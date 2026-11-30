<?php

return [
    'gmail_webhook' => [
        'url' => env('GMAIL_WEBHOOK_URL'),
        'secret' => env('GMAIL_WEBHOOK_SECRET'),
        'from_name' => env('APP_NAME', 'Victoria'),
        'timeout' => (int) env('GMAIL_WEBHOOK_TIMEOUT', 20),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],
];
