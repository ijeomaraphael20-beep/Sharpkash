<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /**
     * Helper to generate a unique idempotency key header array.
     *
     * @return array<string, string>
     */
    protected function idempotencyHeaders(?string $key = null): array
    {
        return [
            'X-Idempotency-Key' => $key ?? (string) Str::uuid(),
            'Accept'            => 'application/json',
        ];
    }

    /**
     * Helper to create a user model cleanly regardless of factory availability.
     */
    protected function createUser(array $overrides = []): \App\Models\User
    {
        $defaults = [
            'first_name'        => 'Chidi',
            'last_name'         => 'Okafor',
            'email'             => 'user_' . Str::random(8) . '@afripay.test',
            'phone'             => '+234803' . random_int(1000000, 9999999),
            'password'          => Hash::make('StrongP@ss123!'),
            'kyc_level'         => 1,
            'status'            => 'active',
            'email_verified_at' => now(),
        ];

        $data = array_merge($defaults, $overrides);

        if (Schema::hasTable('users')) {
            $columns = Schema::getColumnListing('users');
            if (in_array('name', $columns, true) && !isset($data['name'])) {
                $data['name'] = trim(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''));
            }
            if (in_array('referral_code', $columns, true) && !isset($data['referral_code'])) {
                $data['referral_code'] = strtoupper(Str::random(8));
            }
            if (in_array('uuid', $columns, true) && !isset($data['uuid'])) {
                $data['uuid'] = (string) Str::uuid();
            }
            $data = array_filter($data, fn ($v, $k) => in_array($k, $columns, true), ARRAY_FILTER_USE_BOTH);
        }

        $user = new \App\Models\User();
        $user->forceFill($data);
        $user->save();

        return $user->fresh();
    }

    /**
     * Helper to seed a wallet + ledger account + initial credit balance for a user.
     *
     * @return array{wallet_id: int|string, ledger_account_id: int|string|null}
     */
    protected function seedWalletWithBalance(object $user, float $balance = 100000.00, string $currencyCode = 'NGN'): array
    {
        $currencyId = null;
        if (Schema::hasTable('currencies')) {
            $currencyId = DB::table('currencies')->where('code', $currencyCode)->value('id');
            if (!$currencyId) {
                $cols = Schema::getColumnListing('currencies');
                $row = array_filter([
                    'code'       => $currencyCode,
                    'name'       => $currencyCode === 'NGN' ? 'Nigerian Naira' : $currencyCode,
                    'symbol'     => $currencyCode === 'NGN' ? '₦' : '$',
                    'decimals'   => 2,
                    'is_active'  => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ], fn ($v, $k) => in_array($k, $cols, true), ARRAY_FILTER_USE_BOTH);
                $currencyId = DB::table('currencies')->insertGetId($row);
            }
        }

        $ledgerAccountId = null;
        if (Schema::hasTable('ledger_accounts')) {
            $cols = Schema::getColumnListing('ledger_accounts');
            $ledgerRow = array_filter([
                'uuid'          => (string) Str::uuid(),
                'code'          => 'USR-' . $user->id . '-' . $currencyCode . '-' . Str::random(4),
                'name'          => "User {$user->id} {$currencyCode} Wallet",
                'type'          => 'liability',
                'account_type'  => 'liability',
                'currency_code' => $currencyCode,
                'currency_id'   => $currencyId,
                'balance'       => $balance,
                'user_id'       => $user->id,
                'is_system'     => false,
                'created_at'    => now(),
                'updated_at'    => now(),
            ], fn ($v, $k) => in_array($k, $cols, true), ARRAY_FILTER_USE_BOTH);
            $ledgerAccountId = DB::table('ledger_accounts')->insertGetId($ledgerRow);
        }

        $walletId = null;
        if (Schema::hasTable('wallets')) {
            $cols = Schema::getColumnListing('wallets');
            $walletRow = array_filter([
                'uuid'              => (string) Str::uuid(),
                'user_id'           => $user->id,
                'currency_id'       => $currencyId,
                'currency_code'     => $currencyCode,
                'currency'          => $currencyCode,
                'ledger_account_id' => $ledgerAccountId,
                'balance'           => $balance,
                'available_balance' => $balance,
                'locked_balance'    => 0,
                'status'            => 'active',
                'is_active'         => true,
                'is_default'        => $currencyCode === 'NGN',
                'created_at'        => now(),
                'updated_at'        => now(),
            ], fn ($v, $k) => in_array($k, $cols, true), ARRAY_FILTER_USE_BOTH);
            $walletId = DB::table('wallets')->insertGetId($walletRow);
        }

        if ($balance > 0 && $ledgerAccountId && Schema::hasTable('ledger_entries')) {
            $cols = Schema::getColumnListing('ledger_entries');
            $entryRow = array_filter([
                'uuid'              => (string) Str::uuid(),
                'ledger_account_id' => $ledgerAccountId,
                'wallet_id'         => $walletId,
                'entry_type'        => 'credit',
                'type'              => 'credit',
                'amount'            => $balance,
                'balance_after'     => $balance,
                'currency_code'     => $currencyCode,
                'reference'         => 'SEED-' . Str::upper(Str::random(10)),
                'description'       => 'Initial test funding',
                'created_at'        => now(),
                'updated_at'        => now(),
            ], fn ($v, $k) => in_array($k, $cols, true), ARRAY_FILTER_USE_BOTH);
            DB::table('ledger_entries')->insert($entryRow);
        }

        return [
            'wallet_id'         => $walletId,
            'ledger_account_id' => $ledgerAccountId,
        ];
    }
}
