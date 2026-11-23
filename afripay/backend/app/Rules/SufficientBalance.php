<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SufficientBalance
 *
 * Validates that the target wallet has sufficient available balance (derived
 * from the immutable ledger_entries table when available, with safe fallback
 * to wallet available_balance/balance) to cover the requested amount + fee.
 */
class SufficientBalance implements ValidationRule
{
    public function __construct(
        protected int|string $walletId,
        protected string|float $fee = 0
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_numeric($value) || (float) $value <= 0) {
            $fail("The {$attribute} must be a positive numeric amount.");
            return;
        }

        $required = $this->addDecimal((string) $value, (string) $this->fee);
        $balance  = $this->resolveWalletBalance();

        if ($balance === null) {
            $fail('The specified wallet could not be found.');
            return;
        }

        if ($this->compareDecimal($balance, $required) < 0) {
            $fail("Insufficient wallet balance. Available: {$balance}, required: {$required}.");
        }
    }

    /**
     * Compute authoritative wallet balance from ledger_entries when available.
     */
    protected function resolveWalletBalance(): ?string
    {
        if (!Schema::hasTable('wallets')) {
            return null;
        }

        $wallet = DB::table('wallets')->where('id', $this->walletId)->first();
        if (!$wallet) {
            return null;
        }

        if (!empty($wallet->ledger_account_id) && Schema::hasTable('ledger_entries')) {
            $typeCol = Schema::hasColumn('ledger_entries', 'entry_type') ? 'entry_type' : 'type';

            $credits = (string) (DB::table('ledger_entries')
                ->where('ledger_account_id', $wallet->ledger_account_id)
                ->where($typeCol, 'credit')
                ->sum('amount') ?? '0');

            $debits = (string) (DB::table('ledger_entries')
                ->where('ledger_account_id', $wallet->ledger_account_id)
                ->where($typeCol, 'debit')
                ->sum('amount') ?? '0');

            return $this->subDecimal($credits, $debits);
        }

        if (isset($wallet->available_balance)) {
            return (string) $wallet->available_balance;
        }

        return (string) ($wallet->balance ?? '0');
    }

    protected function addDecimal(string $a, string $b): string
    {
        return function_exists('bcadd') ? bcadd($a, $b, 8) : number_format((float) $a + (float) $b, 8, '.', '');
    }

    protected function subDecimal(string $a, string $b): string
    {
        return function_exists('bcsub') ? bcsub($a, $b, 8) : number_format((float) $a - (float) $b, 8, '.', '');
    }

    protected function compareDecimal(string $a, string $b): int
    {
        if (function_exists('bccomp')) {
            return bccomp($a, $b, 8);
        }

        return (float) $a <=> (float) $b;
    }
}
