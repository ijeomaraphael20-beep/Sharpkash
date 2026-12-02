<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlatformSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $settings = [
            // General
            ['key' => 'platform.name', 'value' => 'SharpKash', 'type' => 'string', 'group' => 'general', 'description' => 'Platform display name', 'is_public' => true],
            ['key' => 'platform.default_currency', 'value' => 'NGN', 'type' => 'string', 'group' => 'general', 'description' => 'Default fiat currency code', 'is_public' => true],
            ['key' => 'platform.sandbox_mode', 'value' => 'true', 'type' => 'boolean', 'group' => 'general', 'description' => 'Enable sandbox/mock providers globally', 'is_public' => true],
            ['key' => 'platform.maintenance_mode', 'value' => 'false', 'type' => 'boolean', 'group' => 'general', 'description' => 'Put API and dashboard into maintenance mode', 'is_public' => true],
            ['key' => 'platform.support_email', 'value' => 'support@sharpkash.com', 'type' => 'string', 'group' => 'general', 'description' => 'Customer support email address', 'is_public' => true],
            ['key' => 'platform.supported_countries', 'value' => json_encode(['NG', 'GH', 'KE', 'ZA', 'UG', 'TZ', 'RW']), 'type' => 'json', 'group' => 'general', 'description' => 'Active ISO-2 country codes', 'is_public' => true],

            // Fees
            ['key' => 'fees.transfer_flat_ngn', 'value' => '0.00000000', 'type' => 'decimal', 'group' => 'fees', 'description' => 'Internal P2P wallet transfer fee in NGN', 'is_public' => true],
            ['key' => 'fees.withdrawal_flat_ngn', 'value' => '50.00000000', 'type' => 'decimal', 'group' => 'fees', 'description' => 'Bank withdrawal flat fee in NGN', 'is_public' => true],
            ['key' => 'fees.crypto_trade_percentage', 'value' => '0.5000', 'type' => 'decimal', 'group' => 'fees', 'description' => 'Crypto buy/sell trading fee percentage', 'is_public' => true],
            ['key' => 'fees.crypto_spread_percentage', 'value' => '1.5000', 'type' => 'decimal', 'group' => 'fees', 'description' => 'Default crypto buy/sell spread percentage', 'is_public' => false],
            ['key' => 'fees.flight_service_fee_ngn', 'value' => '2500.00000000', 'type' => 'decimal', 'group' => 'fees', 'description' => 'Flat service fee per flight booking in NGN', 'is_public' => true],
            ['key' => 'fees.bill_payment_flat_ngn', 'value' => '100.00000000', 'type' => 'decimal', 'group' => 'fees', 'description' => 'Default utility bill convenience fee in NGN', 'is_public' => true],

            // KYC Transaction Limits (NGN)
            ['key' => 'limits.kyc_0_daily_ngn', 'value' => '50000.00000000', 'type' => 'decimal', 'group' => 'limits', 'description' => 'Daily transaction limit for KYC Level 0 users', 'is_public' => true],
            ['key' => 'limits.kyc_1_daily_ngn', 'value' => '300000.00000000', 'type' => 'decimal', 'group' => 'limits', 'description' => 'Daily transaction limit for KYC Level 1 users', 'is_public' => true],
            ['key' => 'limits.kyc_2_daily_ngn', 'value' => '2000000.00000000', 'type' => 'decimal', 'group' => 'limits', 'description' => 'Daily transaction limit for KYC Level 2 users', 'is_public' => true],
            ['key' => 'limits.kyc_3_daily_ngn', 'value' => '25000000.00000000', 'type' => 'decimal', 'group' => 'limits', 'description' => 'Daily transaction limit for KYC Level 3 users', 'is_public' => true],

            // AML & Compliance Thresholds
            ['key' => 'aml.single_tx_flag_ngn', 'value' => '5000000.00000000', 'type' => 'decimal', 'group' => 'compliance', 'description' => 'Single transaction threshold to flag for compliance review', 'is_public' => false],
            ['key' => 'aml.daily_total_alert_ngn', 'value' => '10000000.00000000', 'type' => 'decimal', 'group' => 'compliance', 'description' => 'Daily cumulative volume threshold for AML alert', 'is_public' => false],
            ['key' => 'aml.crypto_withdrawal_flag_usdt', 'value' => '10000.00000000', 'type' => 'decimal', 'group' => 'compliance', 'description' => 'Crypto withdrawal threshold (USDT eq.) for AML review', 'is_public' => false],

            // Referrals
            ['key' => 'referrals.enabled', 'value' => 'true', 'type' => 'boolean', 'group' => 'referrals', 'description' => 'Enable referral rewards program', 'is_public' => true],
            ['key' => 'referrals.signup_bonus_ngn', 'value' => '1000.00000000', 'type' => 'decimal', 'group' => 'referrals', 'description' => 'Referrer bonus upon referee qualifying transaction', 'is_public' => true],
            ['key' => 'referrals.min_qualifying_tx_ngn', 'value' => '5000.00000000', 'type' => 'decimal', 'group' => 'referrals', 'description' => 'Minimum first transaction amount for referee to qualify', 'is_public' => true],
        ];

        foreach ($settings as $setting) {
            DB::table('platform_settings')->updateOrInsert(
                ['key' => $setting['key']],
                array_merge($setting, ['created_at' => $now, 'updated_at' => $now])
            );
        }
    }
}
