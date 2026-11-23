<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CountriesAndCurrenciesSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $countries = [
            [
                'name' => 'Nigeria',
                'code' => 'NG',
                'phone_code' => '+234',
                'currency_code' => 'NGN',
                'flag_emoji' => '🇳🇬',
                'capital' => 'Abuja',
                'region' => 'West Africa',
                'is_active' => true,
                'is_supported' => true,
            ],
            [
                'name' => 'Ghana',
                'code' => 'GH',
                'phone_code' => '+233',
                'currency_code' => 'GHS',
                'flag_emoji' => '🇬🇭',
                'capital' => 'Accra',
                'region' => 'West Africa',
                'is_active' => true,
                'is_supported' => true,
            ],
            [
                'name' => 'Kenya',
                'code' => 'KE',
                'phone_code' => '+254',
                'currency_code' => 'KES',
                'flag_emoji' => '🇰🇪',
                'capital' => 'Nairobi',
                'region' => 'East Africa',
                'is_active' => true,
                'is_supported' => true,
            ],
            [
                'name' => 'South Africa',
                'code' => 'ZA',
                'phone_code' => '+27',
                'currency_code' => 'ZAR',
                'flag_emoji' => '🇿🇦',
                'capital' => 'Pretoria',
                'region' => 'Southern Africa',
                'is_active' => true,
                'is_supported' => true,
            ],
            [
                'name' => 'Uganda',
                'code' => 'UG',
                'phone_code' => '+256',
                'currency_code' => 'UGX',
                'flag_emoji' => '🇺🇬',
                'capital' => 'Kampala',
                'region' => 'East Africa',
                'is_active' => true,
                'is_supported' => true,
            ],
            [
                'name' => 'Tanzania',
                'code' => 'TZ',
                'phone_code' => '+255',
                'currency_code' => 'TZS',
                'flag_emoji' => '🇹🇿',
                'capital' => 'Dodoma',
                'region' => 'East Africa',
                'is_active' => true,
                'is_supported' => true,
            ],
            [
                'name' => 'Rwanda',
                'code' => 'RW',
                'phone_code' => '+250',
                'currency_code' => 'RWF',
                'flag_emoji' => '🇷🇼',
                'capital' => 'Kigali',
                'region' => 'East Africa',
                'is_active' => true,
                'is_supported' => true,
            ],
            [
                'name' => 'United States',
                'code' => 'US',
                'phone_code' => '+1',
                'currency_code' => 'USD',
                'flag_emoji' => '🇺🇸',
                'capital' => 'Washington, D.C.',
                'region' => 'North America',
                'is_active' => true,
                'is_supported' => false,
            ],
            [
                'name' => 'United Kingdom',
                'code' => 'GB',
                'phone_code' => '+44',
                'currency_code' => 'GBP',
                'flag_emoji' => '🇬🇧',
                'capital' => 'London',
                'region' => 'Europe',
                'is_active' => true,
                'is_supported' => false,
            ],
        ];

        foreach ($countries as $country) {
            DB::table('countries')->updateOrInsert(
                ['code' => $country['code']],
                array_merge($country, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        $currencies = [
            [
                'code' => 'NGN',
                'name' => 'Nigerian Naira',
                'symbol' => '₦',
                'decimal_places' => 2,
                'is_crypto' => false,
                'is_fiat' => true,
                'is_active' => true,
                'is_base_currency' => true,
                'network_name' => null,
                'min_amount' => '100.00000000',
                'max_amount' => '50000000.00000000',
            ],
            [
                'code' => 'USD',
                'name' => 'US Dollar',
                'symbol' => '$',
                'decimal_places' => 2,
                'is_crypto' => false,
                'is_fiat' => true,
                'is_active' => true,
                'is_base_currency' => false,
                'network_name' => null,
                'min_amount' => '1.00000000',
                'max_amount' => '100000.00000000',
            ],
            [
                'code' => 'GBP',
                'name' => 'British Pound Sterling',
                'symbol' => '£',
                'decimal_places' => 2,
                'is_crypto' => false,
                'is_fiat' => true,
                'is_active' => true,
                'is_base_currency' => false,
                'network_name' => null,
                'min_amount' => '1.00000000',
                'max_amount' => '100000.00000000',
            ],
            [
                'code' => 'GHS',
                'name' => 'Ghanaian Cedi',
                'symbol' => '₵',
                'decimal_places' => 2,
                'is_crypto' => false,
                'is_fiat' => true,
                'is_active' => true,
                'is_base_currency' => false,
                'network_name' => null,
                'min_amount' => '5.00000000',
                'max_amount' => '500000.00000000',
            ],
            [
                'code' => 'KES',
                'name' => 'Kenyan Shilling',
                'symbol' => 'KSh',
                'decimal_places' => 2,
                'is_crypto' => false,
                'is_fiat' => true,
                'is_active' => true,
                'is_base_currency' => false,
                'network_name' => null,
                'min_amount' => '50.00000000',
                'max_amount' => '5000000.00000000',
            ],
            [
                'code' => 'ZAR',
                'name' => 'South African Rand',
                'symbol' => 'R',
                'decimal_places' => 2,
                'is_crypto' => false,
                'is_fiat' => true,
                'is_active' => true,
                'is_base_currency' => false,
                'network_name' => null,
                'min_amount' => '10.00000000',
                'max_amount' => '1000000.00000000',
            ],
            [
                'code' => 'UGX',
                'name' => 'Ugandan Shilling',
                'symbol' => 'USh',
                'decimal_places' => 0,
                'is_crypto' => false,
                'is_fiat' => true,
                'is_active' => true,
                'is_base_currency' => false,
                'network_name' => null,
                'min_amount' => '1000.00000000',
                'max_amount' => '100000000.00000000',
            ],
            [
                'code' => 'TZS',
                'name' => 'Tanzanian Shilling',
                'symbol' => 'TSh',
                'decimal_places' => 0,
                'is_crypto' => false,
                'is_fiat' => true,
                'is_active' => true,
                'is_base_currency' => false,
                'network_name' => null,
                'min_amount' => '1000.00000000',
                'max_amount' => '100000000.00000000',
            ],
            [
                'code' => 'RWF',
                'name' => 'Rwandan Franc',
                'symbol' => 'RF',
                'decimal_places' => 0,
                'is_crypto' => false,
                'is_fiat' => true,
                'is_active' => true,
                'is_base_currency' => false,
                'network_name' => null,
                'min_amount' => '500.00000000',
                'max_amount' => '50000000.00000000',
            ],
            [
                'code' => 'USDT',
                'name' => 'Tether USD',
                'symbol' => 'USDT',
                'decimal_places' => 6,
                'is_crypto' => true,
                'is_fiat' => false,
                'is_active' => true,
                'is_base_currency' => false,
                'network_name' => 'TRC-20',
                'min_amount' => '5.00000000',
                'max_amount' => '500000.00000000',
            ],
            [
                'code' => 'BTC',
                'name' => 'Bitcoin',
                'symbol' => '₿',
                'decimal_places' => 8,
                'is_crypto' => true,
                'is_fiat' => false,
                'is_active' => true,
                'is_base_currency' => false,
                'network_name' => 'Bitcoin',
                'min_amount' => '0.00010000',
                'max_amount' => '10.00000000',
            ],
            [
                'code' => 'ETH',
                'name' => 'Ethereum',
                'symbol' => 'Ξ',
                'decimal_places' => 8,
                'is_crypto' => true,
                'is_fiat' => false,
                'is_active' => true,
                'is_base_currency' => false,
                'network_name' => 'ERC-20',
                'min_amount' => '0.00100000',
                'max_amount' => '100.00000000',
            ],
        ];

        foreach ($currencies as $currency) {
            DB::table('currencies')->updateOrInsert(
                ['code' => $currency['code']],
                array_merge($currency, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        // Seed baseline FX exchange rates
        $exchangeRates = [
            ['from_currency' => 'USD', 'to_currency' => 'NGN', 'rate' => '1600.00000000', 'buy_rate' => '1585.00000000', 'sell_rate' => '1615.00000000'],
            ['from_currency' => 'NGN', 'to_currency' => 'USD', 'rate' => '0.00062500', 'buy_rate' => '0.00061920', 'sell_rate' => '0.00063091'],
            ['from_currency' => 'GBP', 'to_currency' => 'NGN', 'rate' => '2030.00000000', 'buy_rate' => '2010.00000000', 'sell_rate' => '2050.00000000'],
            ['from_currency' => 'USD', 'to_currency' => 'GHS', 'rate' => '15.20000000', 'buy_rate' => '15.05000000', 'sell_rate' => '15.35000000'],
            ['from_currency' => 'USD', 'to_currency' => 'KES', 'rate' => '129.00000000', 'buy_rate' => '127.50000000', 'sell_rate' => '130.50000000'],
            ['from_currency' => 'USD', 'to_currency' => 'ZAR', 'rate' => '18.10000000', 'buy_rate' => '17.90000000', 'sell_rate' => '18.30000000'],
            ['from_currency' => 'NGN', 'to_currency' => 'GHS', 'rate' => '0.00950000', 'buy_rate' => '0.00940000', 'sell_rate' => '0.00960000'],
            ['from_currency' => 'NGN', 'to_currency' => 'KES', 'rate' => '0.08062500', 'buy_rate' => '0.07980000', 'sell_rate' => '0.08145000'],
        ];

        foreach ($exchangeRates as $fx) {
            DB::table('exchange_rates')->updateOrInsert(
                [
                    'from_currency' => $fx['from_currency'],
                    'to_currency' => $fx['to_currency'],
                ],
                array_merge($fx, [
                    'source' => 'system',
                    'is_active' => true,
                    'expires_at' => $now->copy()->addDays(1),
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
            );
        }

        // Seed core double-entry system ledger accounts (Chart of Accounts)
        $systemAccounts = [
            ['code' => 'SYS-ASSET-NGN', 'name' => 'AfriPay Settlement Asset (NGN)', 'type' => 'asset', 'currency_code' => 'NGN'],
            ['code' => 'SYS-ASSET-USD', 'name' => 'AfriPay Settlement Asset (USD)', 'type' => 'asset', 'currency_code' => 'USD'],
            ['code' => 'SYS-ASSET-BTC', 'name' => 'AfriPay Crypto Custody (BTC)', 'type' => 'asset', 'currency_code' => 'BTC'],
            ['code' => 'SYS-ASSET-ETH', 'name' => 'AfriPay Crypto Custody (ETH)', 'type' => 'asset', 'currency_code' => 'ETH'],
            ['code' => 'SYS-ASSET-USDT', 'name' => 'AfriPay Crypto Custody (USDT)', 'type' => 'asset', 'currency_code' => 'USDT'],
            ['code' => 'SYS-LIAB-NGN', 'name' => 'Customer Wallet Liability Control (NGN)', 'type' => 'liability', 'currency_code' => 'NGN'],
            ['code' => 'SYS-INC-FEE-NGN', 'name' => 'Platform Fee Revenue (NGN)', 'type' => 'income', 'currency_code' => 'NGN'],
            ['code' => 'SYS-INC-FEE-USD', 'name' => 'Platform Fee Revenue (USD)', 'type' => 'income', 'currency_code' => 'USD'],
            ['code' => 'SYS-INC-SPREAD', 'name' => 'Crypto & FX Spread Revenue (NGN)', 'type' => 'income', 'currency_code' => 'NGN'],
            ['code' => 'SYS-EXP-REFERRAL', 'name' => 'Referral & Rewards Expense (NGN)', 'type' => 'expense', 'currency_code' => 'NGN'],
            ['code' => 'SYS-EXP-PROVIDER', 'name' => 'Third-Party Provider Fees Expense (NGN)', 'type' => 'expense', 'currency_code' => 'NGN'],
        ];

        foreach ($systemAccounts as $account) {
            $exists = DB::table('ledger_accounts')->where('code', $account['code'])->exists();
            if (!$exists) {
                DB::table('ledger_accounts')->insert([
                    'uuid' => (string) Str::uuid(),
                    'user_id' => null,
                    'type' => $account['type'],
                    'code' => $account['code'],
                    'name' => $account['name'],
                    'currency_code' => $account['currency_code'],
                    'balance' => '0.00000000',
                    'is_system' => true,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Seed default payment providers and methods
        $providers = [
            [
                'name' => 'Paystack',
                'slug' => 'paystack',
                'type' => 'payment_gateway',
                'is_active' => true,
                'is_sandbox' => true,
                'supported_countries' => json_encode(['NG', 'GH', 'KE', 'ZA']),
                'supported_currencies' => json_encode(['NGN', 'GHS', 'KES', 'ZAR', 'USD']),
                'daily_limit' => '50000000.00000000',
                'per_transaction_limit' => '10000000.00000000',
            ],
            [
                'name' => 'Flutterwave',
                'slug' => 'flutterwave',
                'type' => 'payment_gateway',
                'is_active' => true,
                'is_sandbox' => true,
                'supported_countries' => json_encode(['NG', 'GH', 'KE', 'ZA', 'UG', 'TZ', 'RW']),
                'supported_currencies' => json_encode(['NGN', 'GHS', 'KES', 'ZAR', 'UGX', 'TZS', 'RWF', 'USD', 'GBP']),
                'daily_limit' => '50000000.00000000',
                'per_transaction_limit' => '10000000.00000000',
            ],
            [
                'name' => 'Direct Bank Transfer',
                'slug' => 'bank_transfer',
                'type' => 'bank_transfer',
                'is_active' => true,
                'is_sandbox' => true,
                'supported_countries' => json_encode(['NG', 'GH', 'KE', 'ZA']),
                'supported_currencies' => json_encode(['NGN', 'GHS', 'KES', 'ZAR']),
                'daily_limit' => '100000000.00000000',
                'per_transaction_limit' => '20000000.00000000',
            ],
        ];

        foreach ($providers as $provider) {
            DB::table('payment_providers')->updateOrInsert(
                ['slug' => $provider['slug']],
                array_merge($provider, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        $paystackId = DB::table('payment_providers')->where('slug', 'paystack')->value('id');
        $flutterwaveId = DB::table('payment_providers')->where('slug', 'flutterwave')->value('id');
        $bankTransferId = DB::table('payment_providers')->where('slug', 'bank_transfer')->value('id');

        $paymentMethods = [
            [
                'name' => 'Paystack Card Payment',
                'type' => 'card',
                'provider_id' => $paystackId,
                'is_active' => true,
                'min_amount' => '100.00000000',
                'max_amount' => '5000000.00000000',
                'fee_type' => 'percentage',
                'fee_amount' => '0.00000000',
                'fee_percentage' => '1.5000',
                'fee_cap' => '2000.00000000',
                'countries' => json_encode(['NG', 'GH', 'KE', 'ZA']),
            ],
            [
                'name' => 'Paystack Bank Transfer',
                'type' => 'bank_transfer',
                'provider_id' => $paystackId,
                'is_active' => true,
                'min_amount' => '100.00000000',
                'max_amount' => '10000000.00000000',
                'fee_type' => 'fixed',
                'fee_amount' => '50.00000000',
                'fee_percentage' => '0.0000',
                'fee_cap' => null,
                'countries' => json_encode(['NG']),
            ],
            [
                'name' => 'Flutterwave Card & Mobile Money',
                'type' => 'mobile_money',
                'provider_id' => $flutterwaveId,
                'is_active' => true,
                'min_amount' => '100.00000000',
                'max_amount' => '5000000.00000000',
                'fee_type' => 'percentage',
                'fee_amount' => '0.00000000',
                'fee_percentage' => '1.4000',
                'fee_cap' => '2000.00000000',
                'countries' => json_encode(['NG', 'GH', 'KE', 'ZA', 'UG', 'TZ', 'RW']),
            ],
            [
                'name' => 'Virtual Account Transfer (NUBAN)',
                'type' => 'bank_transfer',
                'provider_id' => $bankTransferId,
                'is_active' => true,
                'min_amount' => '100.00000000',
                'max_amount' => '20000000.00000000',
                'fee_type' => 'fixed',
                'fee_amount' => '25.00000000',
                'fee_percentage' => '0.0000',
                'fee_cap' => null,
                'countries' => json_encode(['NG']),
            ],
        ];

        foreach ($paymentMethods as $method) {
            if ($method['provider_id']) {
                DB::table('payment_methods')->updateOrInsert(
                    ['name' => $method['name'], 'provider_id' => $method['provider_id']],
                    array_merge($method, ['created_at' => $now, 'updated_at' => $now])
                );
            }
        }
    }
}
