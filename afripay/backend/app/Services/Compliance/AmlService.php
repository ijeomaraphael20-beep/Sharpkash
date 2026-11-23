<?php

namespace App\Services\Compliance;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * AmlService (Anti-Money Laundering Transaction Monitoring)
 *
 * Monitors transactions against CBN / NFIU-inspired thresholds and typologies:
 *   1. Single transaction > ₦5,000,000 -> flag for compliance review
 *   2. Daily cumulative total > ₦10,000,000 -> alert compliance team
 *   3. Structuring / smurfing pattern: many small transactions to same beneficiary -> flag
 *   4. New account (< 7 days old) transacting > ₦500,000 -> enhanced review
 *   5. Crypto withdrawal > USDT 10,000 equivalent -> flag
 *
 * POLICY: All triggers create audit_logs entries and admin notifications.
 * Transactions are NEVER auto-blocked; they are flagged for human compliance review.
 */
class AmlService
{
    public const SINGLE_TX_LIMIT_NGN = 5_000_000.00;
    public const DAILY_TOTAL_LIMIT_NGN = 10_000_000.00;
    public const NEW_ACCOUNT_DAYS = 7;
    public const NEW_ACCOUNT_LIMIT_NGN = 500_000.00;
    public const CRYPTO_WITHDRAWAL_LIMIT_USDT = 10_000.00;
    public const STRUCTURING_MIN_COUNT = 5;
    public const STRUCTURING_WINDOW_HOURS = 24;

    /**
     * Evaluate a transaction against all AML rules.
     *
     * @param array{
     *   user_id: int|string,
     *   amount: float|string,
     *   currency?: string,
     *   type?: string,
     *   beneficiary_id?: string|int|null,
     *   usdt_equivalent?: float|string|null,
     *   account_created_at?: string|\DateTimeInterface|null,
     *   transaction_id?: int|string|null
     * } $transaction
     *
     * @return array{
     *   flagged: bool,
     *   blocked: bool,
     *   review_level: string,
     *   flags: array<int, array{rule: string, severity: string, description: string}>
     * }
     */
    public function monitorTransaction(array $transaction): array
    {
        $userId         = (string) ($transaction['user_id'] ?? '');
        $amount         = (float) ($transaction['amount'] ?? 0);
        $currency       = strtoupper((string) ($transaction['currency'] ?? 'NGN'));
        $type           = strtolower((string) ($transaction['type'] ?? 'transfer'));
        $beneficiaryId  = $transaction['beneficiary_id'] ?? null;
        $usdtEquivalent = isset($transaction['usdt_equivalent']) ? (float) $transaction['usdt_equivalent'] : null;

        $flags = [];

        // Rule 1: Single transaction > ₦5,000,000
        if ($currency === 'NGN' && $amount > self::SINGLE_TX_LIMIT_NGN) {
            $flags[] = [
                'rule'        => 'SINGLE_TX_THRESHOLD',
                'severity'    => 'high',
                'description' => sprintf(
                    'Single transaction of NGN %s exceeds NGN %s review threshold.',
                    number_format($amount, 2),
                    number_format(self::SINGLE_TX_LIMIT_NGN, 2)
                ),
            ];
        }

        // Rule 2: Daily cumulative total > ₦10,000,000
        if ($currency === 'NGN' && $userId !== '') {
            $dailyTotal = $this->getUserDailyTotal($userId) + $amount;
            if ($dailyTotal > self::DAILY_TOTAL_LIMIT_NGN) {
                $flags[] = [
                    'rule'        => 'DAILY_TOTAL_THRESHOLD',
                    'severity'    => 'critical',
                    'description' => sprintf(
                        'Cumulative 24h volume of NGN %s exceeds NGN %s compliance limit.',
                        number_format($dailyTotal, 2),
                        number_format(self::DAILY_TOTAL_LIMIT_NGN, 2)
                    ),
                ];
            }
        }

        // Rule 3: Structuring / many small transactions to same beneficiary
        if ($userId !== '' && !empty($beneficiaryId)) {
            $recentCount = $this->countRecentTransactionsToBeneficiary($userId, (string) $beneficiaryId);
            if ($recentCount >= self::STRUCTURING_MIN_COUNT) {
                $flags[] = [
                    'rule'        => 'STRUCTURING_PATTERN',
                    'severity'    => 'high',
                    'description' => sprintf(
                        'Potential structuring: %d transactions to beneficiary %s within %d hours.',
                        $recentCount,
                        (string) $beneficiaryId,
                        self::STRUCTURING_WINDOW_HOURS
                    ),
                ];
            }
        }

        // Rule 4: New account (< 7 days) > ₦500,000
        if ($currency === 'NGN' && $amount > self::NEW_ACCOUNT_LIMIT_NGN && $this->isNewAccount($userId, $transaction['account_created_at'] ?? null)) {
            $flags[] = [
                'rule'        => 'NEW_ACCOUNT_HIGH_VALUE',
                'severity'    => 'high',
                'description' => sprintf(
                    'Account created within the last %d days initiated NGN %s transaction (threshold NGN %s).',
                    self::NEW_ACCOUNT_DAYS,
                    number_format($amount, 2),
                    number_format(self::NEW_ACCOUNT_LIMIT_NGN, 2)
                ),
            ];
        }

        // Rule 5: Crypto withdrawal > USDT 10,000 equivalent
        $isCryptoWithdrawal = str_contains($type, 'crypto') && str_contains($type, 'withdraw');
        if ($isCryptoWithdrawal) {
            $effectiveUsdt = $usdtEquivalent ?? ($currency === 'USDT' ? $amount : 0.0);
            if ($effectiveUsdt > self::CRYPTO_WITHDRAWAL_LIMIT_USDT) {
                $flags[] = [
                    'rule'        => 'CRYPTO_WITHDRAWAL_THRESHOLD',
                    'severity'    => 'critical',
                    'description' => sprintf(
                        'Crypto withdrawal equivalent to USDT %s exceeds USDT %s compliance threshold.',
                        number_format($effectiveUsdt, 2),
                        number_format(self::CRYPTO_WITHDRAWAL_LIMIT_USDT, 2)
                    ),
                ];
            }
        }

        $flagged = !empty($flags);
        $reviewLevel = 'none';
        if ($flagged) {
            $severities = array_column($flags, 'severity');
            $reviewLevel = in_array('critical', $severities, true) ? 'enhanced_compliance' : 'standard_review';
            $this->logAndNotify($transaction, $flags, $reviewLevel);
        }

        // Policy: Never block automatically — flag for human compliance review
        return [
            'flagged'      => $flagged,
            'blocked'      => false,
            'review_level' => $reviewLevel,
            'flags'        => $flags,
        ];
    }

    /**
     * Sum user's transactions in the last 24 hours.
     */
    protected function getUserDailyTotal(string $userId): float
    {
        if (!Schema::hasTable('transactions')) {
            return 0.0;
        }

        return (float) DB::table('transactions')
            ->where('user_id', $userId)
            ->whereIn('status', ['completed', 'pending', 'processing'])
            ->where('created_at', '>=', now()->subHours(24))
            ->sum('amount');
    }

    /**
     * Count user's transactions to a specific beneficiary in the structuring window.
     */
    protected function countRecentTransactionsToBeneficiary(string $userId, string $beneficiaryId): int
    {
        if (!Schema::hasTable('transactions')) {
            return 0;
        }

        $query = DB::table('transactions')
            ->where('user_id', $userId)
            ->where('created_at', '>=', now()->subHours(self::STRUCTURING_WINDOW_HOURS));

        if (Schema::hasColumn('transactions', 'metadata')) {
            $query->where('metadata', 'like', '%' . $beneficiaryId . '%');
        } elseif (Schema::hasColumn('transactions', 'recipient_id')) {
            $query->where('recipient_id', $beneficiaryId);
        } else {
            return 0;
        }

        return (int) $query->count();
    }

    /**
     * Determine whether the account is newer than NEW_ACCOUNT_DAYS.
     */
    protected function isNewAccount(string $userId, mixed $accountCreatedAt = null): bool
    {
        if ($accountCreatedAt !== null) {
            return \Illuminate\Support\Carbon::parse($accountCreatedAt)->greaterThan(now()->subDays(self::NEW_ACCOUNT_DAYS));
        }

        if ($userId === '' || !Schema::hasTable('users')) {
            return false;
        }

        $createdAt = DB::table('users')->where('id', $userId)->value('created_at');
        if (!$createdAt) {
            return false;
        }

        return \Illuminate\Support\Carbon::parse($createdAt)->greaterThan(now()->subDays(self::NEW_ACCOUNT_DAYS));
    }

    /**
     * Write AML flags to audit_logs and notify compliance admins.
     */
    protected function logAndNotify(array $transaction, array $flags, string $reviewLevel): void
    {
        Log::warning('AML transaction flag raised for human review', [
            'user_id'        => $transaction['user_id'] ?? null,
            'transaction_id' => $transaction['transaction_id'] ?? null,
            'amount'         => $transaction['amount'] ?? null,
            'currency'       => $transaction['currency'] ?? 'NGN',
            'review_level'   => $reviewLevel,
            'flags'          => $flags,
        ]);

        if (Schema::hasTable('audit_logs')) {
            $columns = Schema::getColumnListing('audit_logs');
            $rawUserId = $transaction['user_id'] ?? null;
            $safeUserId = ($rawUserId && Schema::hasTable('users') && DB::table('users')->where('id', $rawUserId)->exists())
                ? $rawUserId
                : null;
            $record = array_filter([
                'user_id'     => $safeUserId,
                'action'      => 'aml_flag:' . $reviewLevel,
                'model_type'  => 'transaction',
                'model_id'    => $transaction['transaction_id'] ?? null,
                'entity_type' => 'transaction',
                'entity_id'   => $transaction['transaction_id'] ?? null,
                'new_values'  => json_encode([
                    'review_level' => $reviewLevel,
                    'flags'        => $flags,
                    'amount'       => $transaction['amount'] ?? null,
                    'currency'     => $transaction['currency'] ?? 'NGN',
                ]),
                'metadata'    => json_encode([
                    'review_level' => $reviewLevel,
                    'flags'        => $flags,
                    'amount'       => $transaction['amount'] ?? null,
                    'currency'     => $transaction['currency'] ?? 'NGN',
                ]),
                'created_at'  => now(),
                'updated_at'  => now(),
            ], fn ($v, $k) => in_array($k, $columns, true), ARRAY_FILTER_USE_BOTH);

            DB::table('audit_logs')->insert($record);
        }

        if (Schema::hasTable('notifications') && Schema::hasTable('users')) {
            $columns = Schema::getColumnListing('notifications');
            $admins = DB::table('users')
                ->when(Schema::hasColumn('users', 'role'), fn ($q) => $q->whereIn('role', ['super_admin', 'admin', 'compliance']))
                ->limit(10)
                ->pluck('id');

            foreach ($admins as $adminId) {
                $row = array_filter([
                    'user_id'    => $adminId,
                    'type'       => 'aml_alert',
                    'title'      => 'AML Review Required (' . strtoupper($reviewLevel) . ')',
                    'message'    => implode(' | ', array_column($flags, 'description')),
                    'data'       => json_encode([
                        'target_user_id' => $transaction['user_id'] ?? null,
                        'transaction_id' => $transaction['transaction_id'] ?? null,
                        'flags'          => $flags,
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ], fn ($v, $k) => in_array($k, $columns, true), ARRAY_FILTER_USE_BOTH);

                if (!empty($row)) {
                    DB::table('notifications')->insert($row);
                }
            }
        }
    }
}
