<?php

namespace App\Services;

use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * LedgerService
 *
 * Implements strict double-entry accounting using arbitrary-precision bcmath
 * (DECIMAL 20,8). Every financial movement produces balanced debit and credit
 * entries inside a database transaction with row-level pessimistic locking.
 */
class LedgerService
{
    private const SCALE = 8;

    public function getOrCreateSystemAccount(
        string $code,
        string $name,
        string $type,
        string $currencyCode
    ): LedgerAccount {
        $normalizedCode = strtoupper(substr($code, 0, 20));

        return LedgerAccount::firstOrCreate(
            ['code' => $normalizedCode],
            [
                'uuid'          => (string) Str::uuid(),
                'user_id'       => null,
                'type'          => $type,
                'name'          => $name,
                'currency_code' => strtoupper($currencyCode),
                'balance'       => '0.00000000',
                'is_system'     => true,
                'is_active'     => true,
            ]
        );
    }

    public function getOrCreateUserAccount(User $user, string $currencyCode): LedgerAccount
    {
        $cur  = strtoupper($currencyCode);
        $code = substr("USR-{$cur}-{$user->id}", 0, 20);

        return LedgerAccount::firstOrCreate(
            ['code' => $code],
            [
                'uuid'          => (string) Str::uuid(),
                'user_id'       => $user->id,
                'type'          => 'liability',
                'name'          => "{$user->full_name} ({$cur} Wallet Liability)",
                'currency_code' => $cur,
                'balance'       => '0.00000000',
                'is_system'     => false,
                'is_active'     => true,
            ]
        );
    }

    public function createEntry(
        LedgerAccount $account,
        string $type,
        string $amount,
        ?Transaction $transaction = null,
        string $description = '',
        ?string $reference = null,
        array $metadata = []
    ): LedgerEntry {
        if (!in_array($type, ['debit', 'credit'], true)) {
            throw new InvalidArgumentException("Invalid ledger entry type: {$type}");
        }

        $normalizedAmount = $this->normalizeAmount($amount);
        if (bccomp($normalizedAmount, '0', self::SCALE) <= 0) {
            throw new InvalidArgumentException('Ledger entry amount must be strictly positive.');
        }

        /** @var LedgerAccount $locked */
        $locked = LedgerAccount::where('id', $account->id)->lockForUpdate()->firstOrFail();

        $currentBalance = $this->normalizeAmount((string) $locked->balance);
        $isDebitNormal  = in_array($locked->type, ['asset', 'expense'], true);

        if ($isDebitNormal) {
            $newBalance = $type === 'debit'
                ? bcadd($currentBalance, $normalizedAmount, self::SCALE)
                : bcsub($currentBalance, $normalizedAmount, self::SCALE);
        } else {
            $newBalance = $type === 'credit'
                ? bcadd($currentBalance, $normalizedAmount, self::SCALE)
                : bcsub($currentBalance, $normalizedAmount, self::SCALE);
        }

        $locked->balance = $newBalance;
        $locked->save();

        return LedgerEntry::create([
            'uuid'              => (string) Str::uuid(),
            'transaction_id'    => $transaction?->id,
            'ledger_account_id' => $locked->id,
            'type'              => $type,
            'amount'            => $normalizedAmount,
            'balance_after'     => $newBalance,
            'description'       => $description,
            'reference'         => $reference ?? $transaction?->reference,
            'metadata'          => $metadata ?: null,
        ]);
    }

    public function debitAccount(
        LedgerAccount $account,
        string $amount,
        ?Transaction $transaction = null,
        string $description = '',
        ?string $reference = null,
        array $metadata = []
    ): LedgerEntry {
        return $this->createEntry($account, 'debit', $amount, $transaction, $description, $reference, $metadata);
    }

    public function creditAccount(
        LedgerAccount $account,
        string $amount,
        ?Transaction $transaction = null,
        string $description = '',
        ?string $reference = null,
        array $metadata = []
    ): LedgerEntry {
        return $this->createEntry($account, 'credit', $amount, $transaction, $description, $reference, $metadata);
    }

    public function getBalance(LedgerAccount $account): string
    {
        $totals = LedgerEntry::where('ledger_account_id', $account->id)
            ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'debit' THEN amount ELSE 0 END), 0) as total_debits,
                COALESCE(SUM(CASE WHEN type = 'credit' THEN amount ELSE 0 END), 0) as total_credits
            ")
            ->first();

        $debits  = $this->normalizeAmount((string) ($totals->total_debits ?? '0'));
        $credits = $this->normalizeAmount((string) ($totals->total_credits ?? '0'));

        $isDebitNormal = in_array($account->type, ['asset', 'expense'], true);

        return $isDebitNormal
            ? bcsub($debits, $credits, self::SCALE)
            : bcsub($credits, $debits, self::SCALE);
    }

    public function transfer(
        LedgerAccount $debitAccount,
        LedgerAccount $creditAccount,
        string $amount,
        ?Transaction $transaction = null,
        string $description = '',
        ?string $reference = null,
        array $metadata = []
    ): array {
        if ($debitAccount->id === $creditAccount->id) {
            throw new InvalidArgumentException('Debit and credit ledger accounts must be distinct.');
        }

        if (strtoupper($debitAccount->currency_code) !== strtoupper($creditAccount->currency_code)) {
            throw new InvalidArgumentException('Ledger transfer accounts must share the same currency.');
        }

        return DB::transaction(function () use ($debitAccount, $creditAccount, $amount, $transaction, $description, $reference, $metadata) {
            $ids = [$debitAccount->id, $creditAccount->id];
            sort($ids);
            LedgerAccount::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();

            $debitEntry  = $this->debitAccount($debitAccount, $amount, $transaction, $description, $reference, $metadata);
            $creditEntry = $this->creditAccount($creditAccount, $amount, $transaction, $description, $reference, $metadata);

            return [
                'debit'  => $debitEntry,
                'credit' => $creditEntry,
            ];
        });
    }

    public function reverseEntries(Transaction $originalTransaction, Transaction $reversalTransaction, string $reason = ''): array
    {
        $entries = LedgerEntry::where('transaction_id', $originalTransaction->id)
            ->orderBy('id')
            ->get();

        if ($entries->isEmpty()) {
            throw new RuntimeException("No ledger entries found for transaction {$originalTransaction->reference}.");
        }

        return DB::transaction(function () use ($entries, $originalTransaction, $reversalTransaction, $reason) {
            $reversed = [];
            foreach ($entries as $entry) {
                $oppositeType = $entry->type === 'debit' ? 'credit' : 'debit';
                $account      = LedgerAccount::findOrFail($entry->ledger_account_id);

                $reversed[] = $this->createEntry(
                    $account,
                    $oppositeType,
                    (string) $entry->amount,
                    $reversalTransaction,
                    "Reversal of {$originalTransaction->reference}: {$reason}",
                    $reversalTransaction->reference,
                    ['reversed_entry_id' => $entry->id, 'original_reference' => $originalTransaction->reference]
                );
            }

            return $reversed;
        });
    }

    public function normalizeAmount(string|int|float $amount): string
    {
        $clean = trim((string) $amount);
        if (!is_numeric($clean)) {
            throw new InvalidArgumentException("Invalid numeric amount: {$clean}");
        }
        return bcadd($clean, '0', self::SCALE);
    }
}
