<?php

return [
    'paystack' => [
        'secret_key'     => env('PAYSTACK_SECRET_KEY'),
        'public_key'     => env('PAYSTACK_PUBLIC_KEY'),
        'webhook_secret' => env('PAYSTACK_WEBHOOK_SECRET', env('PAYSTACK_SECRET_KEY')),
        'base_url'       => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
        'sandbox'        => env('PAYSTACK_SANDBOX', true),
    ],

    'flutterwave' => [
        'secret_key'     => env('FLUTTERWAVE_SECRET_KEY'),
        'public_key'     => env('FLUTTERWAVE_PUBLIC_KEY'),
        'encryption_key' => env('FLUTTERWAVE_ENCRYPTION_KEY'),
        'webhook_hash'   => env('FLUTTERWAVE_WEBHOOK_SECRET'),
        'base_url'       => env('FLUTTERWAVE_BASE_URL', 'https://api.flutterwave.com/v3'),
        'sandbox'        => env('FLUTTERWAVE_SANDBOX', true),
    ],

    'vtung' => [
        'api_key'  => env('VTUNG_API_KEY', env('VTU_API_KEY')),
        'base_url' => env('VTUNG_BASE_URL', env('VTU_API_URL', 'https://vtu.ng/wp-json/api/v1')),
    ],

    'reloadly' => [
        'client_id'     => env('RELOADLY_CLIENT_ID'),
        'client_secret' => env('RELOADLY_CLIENT_SECRET'),
        'env'           => env('RELOADLY_ENV', 'sandbox'),
    ],

    'duffel' => [
        'api_token' => env('DUFFEL_API_TOKEN'),
        'env'       => env('DUFFEL_ENV', 'test'),
        'base_url'  => env('DUFFEL_BASE_URL', 'https://api.duffel.com'),
    ],

    'coingecko' => [
        'api_key'  => env('COINGECKO_API_KEY'),
        'base_url' => env('COINGECKO_API_URL', 'https://api.coingecko.com/api/v3'),
    ],

    'termii' => [
        'api_key'   => env('TERMII_API_KEY'),
        'sender_id' => env('TERMII_SENDER_ID', 'SharpKash'),
        'base_url'  => env('TERMII_BASE_URL', 'https://api.ng.termii.com/api'),
    ],

    'kyc' => [
        'provider'   => env('KYC_PROVIDER', 'mock'),
        'api_key'    => env('KYC_API_KEY'),
        'api_secret' => env('KYC_API_SECRET'),
    ],
];
