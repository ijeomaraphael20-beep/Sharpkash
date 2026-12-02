<?php

/**
 * SharpKash Third-Party Integrations Configuration
 *
 * Centralizes provider selection, sandbox flags, credentials, endpoints,
 * timeouts, and mock controls for all external integrations.
 */

return [
    'sandbox_mode' => filter_var(
        env('PLATFORM_SANDBOX_MODE', env('SANDBOX_MODE', true)),
        FILTER_VALIDATE_BOOLEAN
    ),

    'timeout' => (int) env('INTEGRATION_HTTP_TIMEOUT', 30),

    'payment' => [
        'provider' => env('PAYMENT_PROVIDER', 'mock'),
        'mock_force_failure' => filter_var(env('MOCK_PAYMENT_FORCE_FAILURE', false), FILTER_VALIDATE_BOOLEAN),
        'paystack' => [
            'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
            'secret_key' => env('PAYSTACK_SECRET_KEY', ''),
            'test_secret_key' => env('PAYSTACK_TEST_SECRET_KEY', env('PAYSTACK_SECRET_KEY', '')),
            'public_key' => env('PAYSTACK_PUBLIC_KEY', ''),
            'webhook_secret' => env('PAYSTACK_WEBHOOK_SECRET', env('PAYSTACK_SECRET_KEY', '')),
            'sandbox' => filter_var(env('PAYSTACK_SANDBOX', env('PLATFORM_SANDBOX_MODE', true)), FILTER_VALIDATE_BOOLEAN),
        ],
        'flutterwave' => [
            'base_url' => env('FLUTTERWAVE_BASE_URL', 'https://api.flutterwave.com/v3'),
            'secret_key' => env('FLUTTERWAVE_SECRET_KEY', ''),
            'test_secret_key' => env('FLUTTERWAVE_TEST_SECRET_KEY', env('FLUTTERWAVE_SECRET_KEY', '')),
            'public_key' => env('FLUTTERWAVE_PUBLIC_KEY', ''),
            'encryption_key' => env('FLUTTERWAVE_ENCRYPTION_KEY', ''),
            'webhook_hash' => env('FLUTTERWAVE_WEBHOOK_HASH', env('FLUTTERWAVE_WEBHOOK_SECRET', '')),
            'sandbox' => filter_var(env('FLUTTERWAVE_SANDBOX', env('PLATFORM_SANDBOX_MODE', true)), FILTER_VALIDATE_BOOLEAN),
        ],
    ],

    'vtu' => [
        'provider' => env('VTU_PROVIDER', 'mock'),
        'vtung' => [
            'base_url' => env('VTUNG_BASE_URL', 'https://vtu.ng/wp-json/api/v1'),
            'api_key' => env('VTUNG_API_KEY', ''),
            'username' => env('VTUNG_USERNAME', ''),
            'password' => env('VTUNG_PASSWORD', ''),
            'sandbox' => filter_var(env('VTUNG_SANDBOX', env('PLATFORM_SANDBOX_MODE', true)), FILTER_VALIDATE_BOOLEAN),
        ],
        'reloadly' => [
            'auth_url' => env('RELOADLY_AUTH_URL', 'https://auth.reloadly.com/oauth/token'),
            'base_url' => env('RELOADLY_BASE_URL', 'https://topups.reloadly.com'),
            'sandbox_base_url' => env('RELOADLY_SANDBOX_BASE_URL', 'https://topups-sandbox.reloadly.com'),
            'client_id' => env('RELOADLY_CLIENT_ID', ''),
            'client_secret' => env('RELOADLY_CLIENT_SECRET', ''),
            'sandbox' => filter_var(env('RELOADLY_SANDBOX', env('RELOADLY_ENV', 'sandbox') !== 'production'), FILTER_VALIDATE_BOOLEAN),
        ],
    ],

    'flights' => [
        'provider' => env('FLIGHT_PROVIDER', 'mock'),
        'duffel' => [
            'base_url' => env('DUFFEL_BASE_URL', 'https://api.duffel.com'),
            'api_token' => env('DUFFEL_API_TOKEN', ''),
            'test_api_token' => env('DUFFEL_TEST_API_TOKEN', env('DUFFEL_API_TOKEN', '')),
            'api_version' => env('DUFFEL_API_VERSION', 'v2'),
            'sandbox' => filter_var(env('DUFFEL_SANDBOX', env('DUFFEL_ENV', 'test') !== 'live'), FILTER_VALIDATE_BOOLEAN),
        ],
    ],

    'crypto' => [
        'provider' => env('CRYPTO_PROVIDER', 'mock'),
        'coingecko' => [
            'base_url' => env('COINGECKO_API_URL', 'https://api.coingecko.com/api/v3'),
            'api_key' => env('COINGECKO_API_KEY', ''),
        ],
        'cache_ttl' => (int) env('CRYPTO_RATE_CACHE_TTL', 60),
        'buy_spread' => (float) env('CRYPTO_BUY_SPREAD', 0.015),
        'sell_spread' => (float) env('CRYPTO_SELL_SPREAD', 0.015),
        'platform_commission' => (float) env('CRYPTO_PLATFORM_FEE', 0.005),
        'usd_ngn_rate' => (float) env('USD_NGN_RATE', 1600.00),
        'exchange_rate_url' => env('EXCHANGE_RATE_API_URL', 'https://open.er-api.com/v6/latest/USD'),
    ],

    'kyc' => [
        'provider' => env('KYC_PROVIDER', 'mock'),
    ],

    'sms' => [
        'provider' => env('SMS_PROVIDER', 'mock'),
        'termii' => [
            'base_url' => env('TERMII_BASE_URL', 'https://api.ng.termii.com/api'),
            'api_key' => env('TERMII_API_KEY', ''),
            'sender_id' => env('TERMII_SENDER_ID', 'SharpKash'),
            'channel' => env('TERMII_CHANNEL', 'dnd'),
            'sandbox' => filter_var(env('TERMII_SANDBOX', env('PLATFORM_SANDBOX_MODE', true)), FILTER_VALIDATE_BOOLEAN),
        ],
    ],
];
