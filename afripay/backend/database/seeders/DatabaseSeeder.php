<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the AfriPay application's database in dependency order.
     */
    public function run(): void
    {
        $this->call([
            CountriesAndCurrenciesSeeder::class,
            RolesPermissionsSeeder::class,
            CryptoAssetsSeeder::class,
            TelecomProvidersSeeder::class,
            BillCategoriesSeeder::class,
            PlatformSettingsSeeder::class,
            AdminUserSeeder::class,
        ]);
    }
}
