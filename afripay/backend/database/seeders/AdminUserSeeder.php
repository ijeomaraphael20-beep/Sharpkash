<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $ngId = DB::table('countries')->where('code', 'NG')->value('id');
        $ngnCurrencyId = DB::table('currencies')->where('code', 'NGN')->value('id');
        $usdCurrencyId = DB::table('currencies')->where('code', 'USD')->value('id');
        $usdtCurrencyId = DB::table('currencies')->where('code', 'USDT')->value('id');

        $roles = DB::table('roles')->pluck('id', 'slug');

        $accounts = [
            [
                'first_name' => 'AfriPay',
                'last_name' => 'SuperAdmin',
                'email' => 'admin@afripay.com',
                'phone' => '+2348000000001',
                'password' => env('ADMIN_DEFAULT_PASSWORD', 'AfriPay@Admin2024!'),
                'referral_code' => 'AFRIPAYADMIN',
                'kyc_level' => 3,
                'is_admin' => true,
                'role_slug' => 'super_admin',
                'initial_ngn_balance' => '0.00000000',
            ],
            [
                'first_name' => 'Compliance',
                'last_name' => 'Officer',
                'email' => 'compliance@afripay.com',
                'phone' => '+2348000000002',
                'password' => env('ADMIN_DEFAULT_PASSWORD', 'AfriPay@Admin2024!'),
                'referral_code' => 'AFRIPAYCOMP',
                'kyc_level' => 3,
                'is_admin' => true,
                'role_slug' => 'compliance_officer',
                'initial_ngn_balance' => '0.00000000',
            ],
            [
                'first_name' => 'Support',
                'last_name' => 'Agent',
                'email' => 'support@afripay.com',
                'phone' => '+2348000000003',
                'password' => env('ADMIN_DEFAULT_PASSWORD', 'AfriPay@Admin2024!'),
                'referral_code' => 'AFRIPAYSUPP',
                'kyc_level' => 3,
                'is_admin' => true,
                'role_slug' => 'support_agent',
                'initial_ngn_balance' => '0.00000000',
            ],
            [
                'first_name' => 'Chinedu',
                'last_name' => 'Okafor',
                'email' => 'demo@afripay.com',
                'phone' => '+2348012345678',
                'password' => 'Demo@AfriPay2024!',
                'referral_code' => 'CHINEDU2024',
                'kyc_level' => 2,
                'is_admin' => false,
                'role_slug' => 'customer',
                'initial_ngn_balance' => '250000.00000000',
            ],
        ];

        DB::transaction(function () use ($accounts, $now, $ngId, $ngnCurrencyId, $usdCurrencyId, $usdtCurrencyId, $roles) {
            foreach ($accounts as $acc) {
                $existingUser = DB::table('users')->where('email', $acc['email'])->first();

                if ($existingUser) {
                    $userId = $existingUser->id;
                } else {
                    $userId = DB::table('users')->insertGetId([
                        'uuid' => (string) Str::uuid(),
                        'first_name' => $acc['first_name'],
                        'last_name' => $acc['last_name'],
                        'email' => $acc['email'],
                        'phone' => $acc['phone'],
                        'country_id' => $ngId,
                        'password' => Hash::make($acc['password']),
                        'email_verified_at' => $now,
                        'phone_verified_at' => $now,
                        'referral_code' => $acc['referral_code'],
                        'referred_by' => null,
                        'status' => 'active',
                        'kyc_level' => $acc['kyc_level'],
                        'is_admin' => $acc['is_admin'],
                        'two_factor_enabled' => false,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                // Ensure profile exists
                DB::table('user_profiles')->updateOrInsert(
                    ['user_id' => $userId],
                    [
                        'country_code' => 'NG',
                        'city' => 'Lagos',
                        'state' => 'Lagos',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );

                // Assign role
                $roleId = $roles[$acc['role_slug']] ?? null;
                if ($roleId) {
                    DB::table('role_user')->updateOrInsert(
                        ['role_id' => $roleId, 'user_id' => $userId],
                        ['created_at' => $now, 'updated_at' => $now]
                    );
                }

                // Provision NGN, USD, and USDT wallets + linked double-entry liability ledger accounts
                $walletConfigs = [
                    ['currency_id' => $ngnCurrencyId, 'code' => 'NGN', 'balance' => $acc['initial_ngn_balance'], 'is_primary' => true],
                    ['currency_id' => $usdCurrencyId, 'code' => 'USD', 'balance' => '0.00000000', 'is_primary' => false],
                    ['currency_id' => $usdtCurrencyId, 'code' => 'USDT', 'balance' => '0.00000000', 'is_primary' => false],
                ];

                foreach ($walletConfigs as $wCfg) {
                    if (!$wCfg['currency_id']) {
                        continue;
                    }

                    $ledgerCode = sprintf('USR-%d-%s', $userId, $wCfg['code']);
                    $ledgerId = DB::table('ledger_accounts')->where('code', $ledgerCode)->value('id');

                    if (!$ledgerId) {
                        $ledgerId = DB::table('ledger_accounts')->insertGetId([
                            'uuid' => (string) Str::uuid(),
                            'user_id' => $userId,
                            'type' => 'liability',
                            'code' => $ledgerCode,
                            'name' => sprintf('%s %s %s Wallet', $acc['first_name'], $acc['last_name'], $wCfg['code']),
                            'currency_code' => $wCfg['code'],
                            'balance' => $wCfg['balance'],
                            'is_system' => false,
                            'is_active' => true,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }

                    $walletExists = DB::table('wallets')
                        ->where('user_id', $userId)
                        ->where('currency_id', $wCfg['currency_id'])
                        ->exists();

                    if (!$walletExists) {
                        DB::table('wallets')->insert([
                            'uuid' => (string) Str::uuid(),
                            'user_id' => $userId,
                            'currency_id' => $wCfg['currency_id'],
                            'currency_code' => $wCfg['code'],
                            'balance' => $wCfg['balance'],
                            'locked_balance' => '0.00000000',
                            'total_deposited' => $wCfg['balance'],
                            'total_withdrawn' => '0.00000000',
                            'ledger_account_id' => $ledgerId,
                            'is_active' => true,
                            'is_primary' => $wCfg['is_primary'],
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);

                        // Record balanced double-entry opening ledger entries for non-zero sandbox seed balances
                        if (bccomp($wCfg['balance'], '0', 8) > 0) {
                            $clearingCode = 'AST-CLR-' . $wCfg['code'];
                            $clearingId = DB::table('ledger_accounts')->where('code', $clearingCode)->value('id');
                            if (!$clearingId) {
                                $clearingId = DB::table('ledger_accounts')->insertGetId([
                                    'uuid' => (string) Str::uuid(),
                                    'user_id' => null,
                                    'type' => 'asset',
                                    'code' => $clearingCode,
                                    'name' => sprintf('Payment Clearing Asset (%s)', $wCfg['code']),
                                    'currency_code' => $wCfg['code'],
                                    'balance' => $wCfg['balance'],
                                    'is_system' => true,
                                    'is_active' => true,
                                    'created_at' => $now,
                                    'updated_at' => $now,
                                ]);
                            }

                            $seedRef = 'SEED-OPEN-' . $userId . '-' . $wCfg['code'];
                            DB::table('ledger_entries')->insert([
                                [
                                    'uuid' => (string) Str::uuid(),
                                    'transaction_id' => null,
                                    'ledger_account_id' => $clearingId,
                                    'type' => 'debit',
                                    'amount' => $wCfg['balance'],
                                    'balance_after' => $wCfg['balance'],
                                    'description' => 'Sandbox demo opening balance clearing debit',
                                    'reference' => $seedRef,
                                    'metadata' => null,
                                    'created_at' => $now,
                                    'updated_at' => $now,
                                ],
                                [
                                    'uuid' => (string) Str::uuid(),
                                    'transaction_id' => null,
                                    'ledger_account_id' => $ledgerId,
                                    'type' => 'credit',
                                    'amount' => $wCfg['balance'],
                                    'balance_after' => $wCfg['balance'],
                                    'description' => 'Sandbox demo opening balance wallet credit',
                                    'reference' => $seedRef,
                                    'metadata' => null,
                                    'created_at' => $now,
                                    'updated_at' => $now,
                                ],
                            ]);
                        }
                    }
                }
            }
        });
    }
}
