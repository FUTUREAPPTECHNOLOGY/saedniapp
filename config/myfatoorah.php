<?php

return [
    'api_key'           => env('MYFATOORAH_API_KEY'),
    'country_code'      => env('MYFATOORAH_COUNTRY_CODE', 'SAU'),
    'is_test'           => env('MYFATOORAH_TEST_MODE', true),
    'currency'          => env('MYFATOORAH_CURRENCY', 'SAR'),
    'payment_method_id' => env('MYFATOORAH_PAYMENT_METHOD_ID', 2),
    'webhook_secret'    => env('MYFATOORAH_WEBHOOK_SECRET'),

    /**
     * How long a generated MyFatoorah payment link is considered valid.
     * After this period, retry-payment will request a fresh invoice.
     * MyFatoorah has no API to query link expiry, so this is our local TTL.
     */
    'payment_link_ttl_minutes' => env('MYFATOORAH_LINK_TTL_MINUTES', 60),
];
