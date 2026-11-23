<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TelecomProvidersSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $countryIds = DB::table('countries')->pluck('id', 'code');
        $ngId = $countryIds['NG'] ?? 1;
        $ghId = $countryIds['GH'] ?? $ngId;
        $keId = $countryIds['KE'] ?? $ngId;
        $zaId = $countryIds['ZA'] ?? $ngId;

        $providers = [
            [
                'name' => 'MTN Nigeria',
                'slug' => 'mtn-ng',
                'country_id' => $ngId,
                'network_code' => 'mtn',
                'is_active' => true,
                'airtime_enabled' => true,
                'data_enabled' => true,
                'min_airtime' => '50.00000000',
                'max_airtime' => '50000.00000000',
                'logo_url' => '/images/telecom/mtn.svg',
                'packages' => [
                    ['name' => 'MTN 500MB SME (30 Days)', 'code' => 'mtn-500mb-30d', 'data_allowance' => '500MB', 'validity_days' => 30, 'price' => '180.00000000', 'sort_order' => 1],
                    ['name' => 'MTN 1GB Monthly', 'code' => 'mtn-1gb-30d', 'data_allowance' => '1GB', 'validity_days' => 30, 'price' => '350.00000000', 'sort_order' => 2],
                    ['name' => 'MTN 2GB Monthly', 'code' => 'mtn-2gb-30d', 'data_allowance' => '2GB', 'validity_days' => 30, 'price' => '700.00000000', 'sort_order' => 3],
                    ['name' => 'MTN 5GB Monthly', 'code' => 'mtn-5gb-30d', 'data_allowance' => '5GB', 'validity_days' => 30, 'price' => '1650.00000000', 'sort_order' => 4],
                    ['name' => 'MTN 10GB Monthly', 'code' => 'mtn-10gb-30d', 'data_allowance' => '10GB', 'validity_days' => 30, 'price' => '3200.00000000', 'sort_order' => 5],
                    ['name' => 'MTN 20GB Monthly', 'code' => 'mtn-20gb-30d', 'data_allowance' => '20GB', 'validity_days' => 30, 'price' => '5500.00000000', 'sort_order' => 6],
                ],
            ],
            [
                'name' => 'Airtel Nigeria',
                'slug' => 'airtel-ng',
                'country_id' => $ngId,
                'network_code' => 'airtel',
                'is_active' => true,
                'airtime_enabled' => true,
                'data_enabled' => true,
                'min_airtime' => '50.00000000',
                'max_airtime' => '50000.00000000',
                'logo_url' => '/images/telecom/airtel.svg',
                'packages' => [
                    ['name' => 'Airtel 1GB (7 Days)', 'code' => 'airtel-1gb-7d', 'data_allowance' => '1GB', 'validity_days' => 7, 'price' => '350.00000000', 'sort_order' => 1],
                    ['name' => 'Airtel 2GB Monthly', 'code' => 'airtel-2gb-30d', 'data_allowance' => '2GB', 'validity_days' => 30, 'price' => '700.00000000', 'sort_order' => 2],
                    ['name' => 'Airtel 5GB Monthly', 'code' => 'airtel-5gb-30d', 'data_allowance' => '5GB', 'validity_days' => 30, 'price' => '1600.00000000', 'sort_order' => 3],
                    ['name' => 'Airtel 10GB Monthly', 'code' => 'airtel-10gb-30d', 'data_allowance' => '10GB', 'validity_days' => 30, 'price' => '3100.00000000', 'sort_order' => 4],
                ],
            ],
            [
                'name' => 'Globacom (Glo)',
                'slug' => 'glo-ng',
                'country_id' => $ngId,
                'network_code' => 'glo',
                'is_active' => true,
                'airtime_enabled' => true,
                'data_enabled' => true,
                'min_airtime' => '50.00000000',
                'max_airtime' => '50000.00000000',
                'logo_url' => '/images/telecom/glo.svg',
                'packages' => [
                    ['name' => 'Glo 1.35GB (14 Days)', 'code' => 'glo-1.35gb-14d', 'data_allowance' => '1.35GB', 'validity_days' => 14, 'price' => '500.00000000', 'sort_order' => 1],
                    ['name' => 'Glo 3.9GB Monthly', 'code' => 'glo-3.9gb-30d', 'data_allowance' => '3.9GB', 'validity_days' => 30, 'price' => '1000.00000000', 'sort_order' => 2],
                    ['name' => 'Glo 9.2GB Monthly', 'code' => 'glo-9.2gb-30d', 'data_allowance' => '9.2GB', 'validity_days' => 30, 'price' => '2000.00000000', 'sort_order' => 3],
                    ['name' => 'Glo 18GB Monthly', 'code' => 'glo-18gb-30d', 'data_allowance' => '18GB', 'validity_days' => 30, 'price' => '4000.00000000', 'sort_order' => 4],
                ],
            ],
            [
                'name' => '9mobile Nigeria',
                'slug' => '9mobile-ng',
                'country_id' => $ngId,
                'network_code' => 'etisalat',
                'is_active' => true,
                'airtime_enabled' => true,
                'data_enabled' => true,
                'min_airtime' => '50.00000000',
                'max_airtime' => '50000.00000000',
                'logo_url' => '/images/telecom/9mobile.svg',
                'packages' => [
                    ['name' => '9mobile 1.5GB Monthly', 'code' => '9mobile-1.5gb-30d', 'data_allowance' => '1.5GB', 'validity_days' => 30, 'price' => '1000.00000000', 'sort_order' => 1],
                    ['name' => '9mobile 4.5GB Monthly', 'code' => '9mobile-4.5gb-30d', 'data_allowance' => '4.5GB', 'validity_days' => 30, 'price' => '2000.00000000', 'sort_order' => 2],
                    ['name' => '9mobile 11GB Monthly', 'code' => '9mobile-11gb-30d', 'data_allowance' => '11GB', 'validity_days' => 30, 'price' => '4000.00000000', 'sort_order' => 3],
                ],
            ],
            [
                'name' => 'MTN Ghana',
                'slug' => 'mtn-gh',
                'country_id' => $ghId,
                'network_code' => 'mtn-gh',
                'is_active' => true,
                'airtime_enabled' => true,
                'data_enabled' => true,
                'min_airtime' => '5.00000000',
                'max_airtime' => '1000.00000000',
                'logo_url' => '/images/telecom/mtn.svg',
                'packages' => [],
            ],
            [
                'name' => 'Safaricom Kenya',
                'slug' => 'safaricom-ke',
                'country_id' => $keId,
                'network_code' => 'safaricom-ke',
                'is_active' => true,
                'airtime_enabled' => true,
                'data_enabled' => true,
                'min_airtime' => '50.00000000',
                'max_airtime' => '20000.00000000',
                'logo_url' => '/images/telecom/safaricom.svg',
                'packages' => [],
            ],
            [
                'name' => 'Vodacom South Africa',
                'slug' => 'vodacom-za',
                'country_id' => $zaId,
                'network_code' => 'vodacom-za',
                'is_active' => true,
                'airtime_enabled' => true,
                'data_enabled' => true,
                'min_airtime' => '10.00000000',
                'max_airtime' => '5000.00000000',
                'logo_url' => '/images/telecom/vodacom.svg',
                'packages' => [],
            ],
        ];

        foreach ($providers as $provider) {
            $packages = $provider['packages'];
            unset($provider['packages']);

            DB::table('telecom_providers')->updateOrInsert(
                ['slug' => $provider['slug']],
                array_merge($provider, ['created_at' => $now, 'updated_at' => $now])
            );

            $providerId = DB::table('telecom_providers')->where('slug', $provider['slug'])->value('id');

            foreach ($packages as $pkg) {
                DB::table('data_packages')->updateOrInsert(
                    ['provider_id' => $providerId, 'code' => $pkg['code']],
                    array_merge($pkg, [
                        'provider_id' => $providerId,
                        'currency_code' => 'NGN',
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])
                );
            }
        }
    }
}
