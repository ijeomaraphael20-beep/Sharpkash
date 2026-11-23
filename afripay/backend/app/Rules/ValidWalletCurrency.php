<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ValidWalletCurrency
 *
 * Validates that:
 *   1. The supplied currency code is an active supported AfriPay currency
 *   2. When a walletId is provided, the wallet's currency matches the requested transaction currency
 */
class ValidWalletCurrency implements ValidationRule
{
    public const SUPPORTED_CURRENCIES = [
        'NGN', 'USD', 'GHS', 'KES', 'ZAR', 'UGX', 'TZS', 'RWF',
        'BTC', 'ETH', 'USDT',
    ];

    public function __construct(
        protected int|string|null $walletId = null
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) || trim($value) === '') {
            $fail("The {$attribute} must be a valid ISO currency code.");
            return;
        }

        $currency = strtoupper(trim($value));

        // 1. Verify currency is supported (check DB first, fallback to static list)
        if (!$this->isSupportedCurrency($currency)) {
            $fail("The currency '{$currency}' is not supported on AfriPay.");
            return;
        }

        // 2. If a walletId is provided, verify the wallet supports this currency
        if ($this->walletId !== null && Schema::hasTable('wallets')) {
            $wallet = DB::table('wallets')->where('id', $this->walletId)->first();

            if (!$wallet) {
                $fail('The specified wallet does not exist.');
                return;
            }

            $walletCurrency = $this->resolveWalletCurrencyCode($wallet);

            if ($walletCurrency !== null && strtoupper($walletCurrency) !== $currency) {
                $fail("Wallet currency mismatch: this wallet supports {$walletCurrency}, not {$currency}.");
            }
        }
    }

    protected function isSupportedCurrency(string $currency): bool
    {
        if (Schema::hasTable('currencies')) {
            $query = DB::table('currencies')->where('code', $currency);
            if (Schema::hasColumn('currencies', 'is_active')) {
                $query->where('is_active', true);
            }
            if ($query->exists()) {
                return true;
            }
            // If currencies table has rows and this code isn't active, reject
            if (DB::table('currencies')->count() > 0) {
                return false;
            }
        }

        return in_array($currency, self::SUPPORTED_CURRENCIES, true);
    }

    protected function resolveWalletCurrencyCode(object $wallet): ?string
    {
        if (!empty($wallet->currency_code)) {
            return (string) $wallet->currency_code;
        }

        if (!empty($wallet->currency)) {
            return (string) $wallet->currency;
        }

        if (!empty($wallet->currency_id) && Schema::hasTable('currencies')) {
            $code = DB::table('currencies')->where('id', $wallet->currency_id)->value('code');
            return $code ? (string) $code : null;
        }

        return null;
    }
}
