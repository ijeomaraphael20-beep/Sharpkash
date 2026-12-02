<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SharpKash Platform Configuration
    |--------------------------------------------------------------------------
    */

    'name' => env('PLATFORM_NAME', 'SharpKash'),

    'sandbox_mode' => env('SANDBOX_MODE', true),

    /*
    |--------------------------------------------------------------------------
    | Transaction Fees
    |--------------------------------------------------------------------------
    */
    'fees' => [
        'transfer_percentage' => env('FEE_TRANSFER_PERCENTAGE', 0.5),
        'transfer_flat'       => env('FEE_TRANSFER_FLAT', 50),     // in kobo/cents
        'transfer_cap'        => env('FEE_TRANSFER_CAP', 2000),
        'withdrawal_flat'     => env('FEE_WITHDRAWAL_FLAT', 100),
        'crypto_buy_pct'      => env('FEE_CRYPTO_BUY_PCT', 1.0),
        'crypto_sell_pct'     => env('FEE_CRYPTO_SELL_PCT', 1.0),
        'airtime_pct'         => env('FEE_AIRTIME_PCT', 0),
        'data_pct'            => env('FEE_DATA_PCT', 0),
        'bill_flat'           => env('FEE_BILL_FLAT', 100),
        'flight_pct'          => env('FEE_FLIGHT_PCT', 1.5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Transaction Limits (amounts in minor units, e.g. kobo)
    |--------------------------------------------------------------------------
    */
    'limits' => [
        'deposit_min'       => env('PLATFORM_MIN_DEPOSIT', 10000),
        'deposit_max'       => env('PLATFORM_MAX_DEPOSIT', 500000000),
        'withdrawal_min'    => env('PLATFORM_MIN_WITHDRAWAL', 50000),
        'withdrawal_max'    => env('PLATFORM_MAX_WITHDRAWAL', 200000000),
        'transfer_min'      => env('PLATFORM_MIN_TRANSFER', 1000),
        'transfer_max'      => env('PLATFORM_MAX_TRANSFER', 100000000),
        'crypto_buy_min'    => env('PLATFORM_CRYPTO_BUY_MIN', 100000),
        'crypto_sell_min'   => env('PLATFORM_CRYPTO_SELL_MIN', 100000),
    ],

    /*
    |--------------------------------------------------------------------------
    | KYC Levels and Requirements
    |--------------------------------------------------------------------------
    */
    'kyc' => [
        'provider'       => env('KYC_PROVIDER', 'sandbox'),
        'api_key'        => env('KYC_API_KEY'),
        'api_secret'     => env('KYC_API_SECRET'),
        'webhook_secret' => env('KYC_WEBHOOK_SECRET'),

        'levels' => [
            0 => ['name' => 'Unverified',    'daily_limit' => 0,        'monthly_limit' => 0],
            1 => ['name' => 'Basic',         'daily_limit' => 5000000,  'monthly_limit' => 20000000],
            2 => ['name' => 'Intermediate',  'daily_limit' => 20000000, 'monthly_limit' => 100000000],
            3 => ['name' => 'Advanced',      'daily_limit' => 50000000, 'monthly_limit' => 500000000],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Payment Gateways
    |--------------------------------------------------------------------------
    */
    'paystack' => [
        'secret_key'      => env('PAYSTACK_SECRET_KEY'),
        'public_key'      => env('PAYSTACK_PUBLIC_KEY'),
        'webhook_secret'  => env('PAYSTACK_WEBHOOK_SECRET'),
        'base_url'        => 'https://api.paystack.co',
    ],

    'flutterwave' => [
        'secret_key'      => env('FLUTTERWAVE_SECRET_KEY'),
        'public_key'      => env('FLUTTERWAVE_PUBLIC_KEY'),
        'webhook_secret'  => env('FLUTTERWAVE_WEBHOOK_SECRET'),
        'base_url'        => 'https://api.flutterwave.com/v3',
    ],

    /*
    |--------------------------------------------------------------------------
    | Crypto Configuration
    |--------------------------------------------------------------------------
    */
    'crypto' => [
        'provider'    => env('CRYPTO_PROVIDER', 'sandbox'),
        'binance'     => [
            'api_key'    => env('BINANCE_API_KEY'),
            'secret_key' => env('BINANCE_SECRET_KEY'),
            'base_url'   => 'https://api.binance.com',
        ],
        'coingecko'   => [
            'api_key'  => env('COINGECKO_API_KEY'),
            'base_url' => 'https://api.coingecko.com/api/v3',
        ],
        'rate_refresh_seconds' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Flight Configuration
    |--------------------------------------------------------------------------
    */
    'flight' => [
        'provider'  => env('FLIGHT_PROVIDER', 'sandbox'),
        'amadeus'   => [
            'client_id'     => env('AMADEUS_CLIENT_ID'),
            'client_secret' => env('AMADEUS_CLIENT_SECRET'),
            'base_url'      => env('AMADEUS_BASE_URL', 'https://test.api.amadeus.com'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | VTU (Airtime/Data) Configuration
    |--------------------------------------------------------------------------
    */
    'vtu' => [
        'provider'  => env('VTU_PROVIDER', 'sandbox'),
        'vtpass'    => [
            'api_key'    => env('VTPASS_API_KEY'),
            'secret_key' => env('VTPASS_SECRET_KEY'),
            'base_url'   => env('VTPASS_BASE_URL', 'https://sandbox.vtpass.com/api'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Bill Payment Configuration
    |--------------------------------------------------------------------------
    */
    'bills' => [
        'provider'    => env('BILL_PROVIDER', 'sandbox'),
        'quickteller' => [
            'client_id'     => env('QUICKTELLER_CLIENT_ID'),
            'client_secret' => env('QUICKTELLER_CLIENT_SECRET'),
            'terminal_id'   => env('QUICKTELLER_TERMINAL_ID'),
            'base_url'      => 'https://sandboxapi.interswitchng.com',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | SMS / Notifications
    |--------------------------------------------------------------------------
    */
    'sms' => [
        'provider'  => env('SMS_PROVIDER', 'sandbox'),
        'termii'    => [
            'api_key'   => env('TERMII_API_KEY'),
            'sender_id' => env('TERMII_SENDER_ID', 'SharpKash'),
            'base_url'  => 'https://api.ng.termii.com/api',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Referral Settings
    |--------------------------------------------------------------------------
    */
    'referral' => [
        'reward_amount'    => env('REFERRAL_REWARD_AMOUNT', 50000), // in kobo
        'referee_reward'   => env('REFERRAL_REFEREE_REWARD', 50000),
        'min_transactions' => env('REFERRAL_MIN_TRANSACTIONS', 1),
    ],

    /*
    |--------------------------------------------------------------------------
    | Idempotency
    |--------------------------------------------------------------------------
    */
    'idempotency' => [
        'ttl_hours' => 24,
        'header'    => 'Idempotency-Key',
    ],
];
