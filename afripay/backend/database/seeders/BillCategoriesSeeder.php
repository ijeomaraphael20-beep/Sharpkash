<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BillCategoriesSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $ngId = DB::table('countries')->where('code', 'NG')->value('id') ?? 1;

        $categories = [
            [
                'name' => 'Electricity',
                'slug' => 'electricity',
                'icon' => 'zap',
                'description' => 'Prepaid and postpaid electricity bill payments across DISCOs.',
                'is_active' => true,
                'sort_order' => 1,
                'providers' => [
                    ['name' => 'Ikeja Electric (IKEDC)', 'slug' => 'ikedc', 'biller_code' => 'ikeja-electric', 'service_type' => 'prepaid', 'validation_field_label' => 'Meter Number', 'min_amount' => '1000.00000000', 'max_amount' => '500000.00000000', 'service_fee' => '100.00000000'],
                    ['name' => 'Eko Electric (EKEDC)', 'slug' => 'ekedc', 'biller_code' => 'eko-electric', 'service_type' => 'prepaid', 'validation_field_label' => 'Meter Number', 'min_amount' => '1000.00000000', 'max_amount' => '500000.00000000', 'service_fee' => '100.00000000'],
                    ['name' => 'Abuja Electric (AEDC)', 'slug' => 'aedc', 'biller_code' => 'abuja-electric', 'service_type' => 'prepaid', 'validation_field_label' => 'Meter Number', 'min_amount' => '1000.00000000', 'max_amount' => '500000.00000000', 'service_fee' => '100.00000000'],
                    ['name' => 'Ibadan Electric (IBEDC)', 'slug' => 'ibedc', 'biller_code' => 'ibadan-electric', 'service_type' => 'prepaid', 'validation_field_label' => 'Meter Number', 'min_amount' => '1000.00000000', 'max_amount' => '500000.00000000', 'service_fee' => '100.00000000'],
                    ['name' => 'Port Harcourt Electric (PHED)', 'slug' => 'phed', 'biller_code' => 'portharcourt-electric', 'service_type' => 'prepaid', 'validation_field_label' => 'Meter Number', 'min_amount' => '1000.00000000', 'max_amount' => '500000.00000000', 'service_fee' => '100.00000000'],
                ],
            ],
            [
                'name' => 'Cable TV',
                'slug' => 'cable-tv',
                'icon' => 'tv',
                'description' => 'Pay TV subscriptions and bouquet renewals.',
                'is_active' => true,
                'sort_order' => 2,
                'providers' => [
                    [
                        'name' => 'DStv',
                        'slug' => 'dstv',
                        'biller_code' => 'dstv',
                        'service_type' => 'cable_tv',
                        'validation_field_label' => 'Smartcard / IUC Number',
                        'min_amount' => '3000.00000000',
                        'max_amount' => '100000.00000000',
                        'service_fee' => '100.00000000',
                        'packages' => json_encode([
                            ['code' => 'dstv-padi', 'name' => 'DStv Padi', 'price' => 3600],
                            ['code' => 'dstv-yanga', 'name' => 'DStv Yanga', 'price' => 5100],
                            ['code' => 'dstv-confam', 'name' => 'DStv Confam', 'price' => 9300],
                            ['code' => 'dstv-compact', 'name' => 'DStv Compact', 'price' => 15700],
                            ['code' => 'dstv-compact-plus', 'name' => 'DStv Compact Plus', 'price' => 25000],
                            ['code' => 'dstv-premium', 'name' => 'DStv Premium', 'price' => 37000],
                        ]),
                    ],
                    [
                        'name' => 'GOtv',
                        'slug' => 'gotv',
                        'biller_code' => 'gotv',
                        'service_type' => 'cable_tv',
                        'validation_field_label' => 'IUC Number',
                        'min_amount' => '1500.00000000',
                        'max_amount' => '50000.00000000',
                        'service_fee' => '100.00000000',
                        'packages' => json_encode([
                            ['code' => 'gotv-smallie', 'name' => 'GOtv Smallie', 'price' => 1575],
                            ['code' => 'gotv-jinja', 'name' => 'GOtv Jinja', 'price' => 3300],
                            ['code' => 'gotv-jolli', 'name' => 'GOtv Jolli', 'price' => 4850],
                            ['code' => 'gotv-max', 'name' => 'GOtv Max', 'price' => 7200],
                            ['code' => 'gotv-supa', 'name' => 'GOtv Supa', 'price' => 9600],
                        ]),
                    ],
                    [
                        'name' => 'StarTimes',
                        'slug' => 'startimes',
                        'biller_code' => 'startimes',
                        'service_type' => 'cable_tv',
                        'validation_field_label' => 'Smartcard Number',
                        'min_amount' => '1000.00000000',
                        'max_amount' => '50000.00000000',
                        'service_fee' => '100.00000000',
                        'packages' => json_encode([
                            ['code' => 'nova', 'name' => 'StarTimes Nova', 'price' => 1900],
                            ['code' => 'basic', 'name' => 'StarTimes Basic', 'price' => 3700],
                            ['code' => 'smart', 'name' => 'StarTimes Smart', 'price' => 4700],
                            ['code' => 'classic', 'name' => 'StarTimes Classic', 'price' => 5500],
                            ['code' => 'super', 'name' => 'StarTimes Super', 'price' => 9000],
                        ]),
                    ],
                ],
            ],
            [
                'name' => 'Internet',
                'slug' => 'internet',
                'icon' => 'wifi',
                'description' => 'Broadband and fiber internet subscriptions.',
                'is_active' => true,
                'sort_order' => 3,
                'providers' => [
                    ['name' => 'Spectranet', 'slug' => 'spectranet', 'biller_code' => 'spectranet', 'service_type' => 'internet', 'validation_field_label' => 'User ID', 'min_amount' => '1000.00000000', 'max_amount' => '100000.00000000', 'service_fee' => '100.00000000'],
                    ['name' => 'Smile Communications', 'slug' => 'smile', 'biller_code' => 'smile-direct', 'service_type' => 'internet', 'validation_field_label' => 'Account ID', 'min_amount' => '1000.00000000', 'max_amount' => '100000.00000000', 'service_fee' => '100.00000000'],
                ],
            ],
            [
                'name' => 'Education',
                'slug' => 'education',
                'icon' => 'graduation-cap',
                'description' => 'Examination pins and school fees.',
                'is_active' => true,
                'sort_order' => 4,
                'providers' => [
                    ['name' => 'WAEC Result Checker', 'slug' => 'waec', 'biller_code' => 'waec', 'service_type' => 'education', 'validation_field_label' => 'Candidate Number', 'min_amount' => '3500.00000000', 'max_amount' => '50000.00000000', 'service_fee' => '100.00000000'],
                    ['name' => 'JAMB e-PIN', 'slug' => 'jamb', 'biller_code' => 'jamb', 'service_type' => 'education', 'validation_field_label' => 'Profile Code', 'min_amount' => '4700.00000000', 'max_amount' => '20000.00000000', 'service_fee' => '100.00000000'],
                ],
            ],
        ];

        foreach ($categories as $category) {
            $providers = $category['providers'];
            unset($category['providers']);

            DB::table('bill_categories')->updateOrInsert(
                ['slug' => $category['slug']],
                array_merge($category, ['created_at' => $now, 'updated_at' => $now])
            );

            $categoryId = DB::table('bill_categories')->where('slug', $category['slug'])->value('id');

            foreach ($providers as $provider) {
                DB::table('bill_providers')->updateOrInsert(
                    ['slug' => $provider['slug']],
                    array_merge([
                        'category_id' => $categoryId,
                        'country_id' => $ngId,
                        'requires_validation' => true,
                        'packages' => null,
                        'is_active' => true,
                        'logo_url' => '/images/bills/' . $provider['slug'] . '.svg',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], $provider)
                );
            }
        }
    }
}
