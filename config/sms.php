<?php

return [
    'driver' => env('SMS_DRIVER', 'log'),

    'otp_template' => env('SMS_OTP_TEMPLATE'),

    'dreams' => [
        'user'        => env('DREAMS_SMS_USER'),
        'secret_key'  => env('DREAMS_SMS_SECRET_KEY'),
        'sender_name' => env('DREAMS_SMS_SENDER_NAME'),
        'timeout'     => (int) env('DREAMS_SMS_TIMEOUT', 10),
    ],

    'osus' => [
        'base_url'    => env('OSUS_SMS_BASE_URL'),
        'send_path'   => env('OSUS_SMS_SEND_PATH', '/send'),
        'user'        => env('OSUS_SMS_CLIENT_ID'),
        'secret_key'  => env('OSUS_SMS_CLIENT_SECRET'),
        'sender_name' => env('OSUS_SMS_SENDER_NAME'),
        'timeout'     => (int) env('OSUS_SMS_TIMEOUT', 10),
    ],
];
