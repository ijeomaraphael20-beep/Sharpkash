<?php

namespace App\Services\Security;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * FraudDetectionService
 *
 * Real-time heuristic fraud scoring & anomaly detection engine for SharpKash:
 *   1. Multiple failed transactions in a short window (velocity check)
 *   2. Unusual transaction amount compared to user's historical average
 *   3. New/unrecognized device combined with high-value transaction
 *   4. IP geolocation mismatch (impossible travel / country jump)
 *   5. Rapid account switching from the same IP or device fingerprint
 *
 * When flagged: logs to audit_logs, dispatches compliance team notification,
 * and returns risk score + hold recommendation (`allow`, `review`, `hold`).
 */
class FraudDetectionService
{
    protected const FAILED_TX_THRESHOLD = 3;
    protected const FAILED_TX_WINDOW_MINUTES = 15;
    protected const AMOUNT_SPIKE_MULTIPLIER = 5.0;
    protected const HIGH_VALUE_NGN_THRESHOLD = 250000.00;
    protected const RAPID_ACCOUNT_SWITCH_THRESHOLD = 3;
    protected const RAPID_ACCOUNT_SWITCH_WINDOW_SECONDS = 900; // 15 min
    protected const HOLD_SCORE_THRESHOLD = 70;
    protected const REVIEW_SCORE_THRESHOLD = 35;

    /**
     * Evaluate a financial transaction for fraud risk.
     *
     * @param array{
     *   user_id: int|string,
     *   amount: float|string,
     *   currency?: string,
     *   ip_address?: string,
     *   device_id?: string,
     *   country_code?: string,
     *   transaction_id?: int|string|null,
     *   type?: string
     * } $context
     *
     * @return array{
     *   flagged: bool,
     *   action: string,
     *   risk_score: int,
     *   reasons: array<int, string>,
     *   evaluated_at: string
     * }
     */
    public function evaluateTransaction(array $context): array
    {
        $userId      = (string) ($context['user_id'] ?? '');
        $amount      = (float) ($context['amount'] ?? 0);
        $ipAddress   = (string) ($context['ip_address'] ?? request()->ip() ?? '');
        $deviceId    = (string) ($context['device_id'] ?? request()->header('X-Device-Id', ''));
        $countryCode = strtoupper((string) ($context['country_code'] ?? ''));

        $riskScore = 0;
        $reasons   = [];

        // Rule 1: Multiple failed transactions in short window
        $failedCount = $this->countRecentFailedTransactions($userId);
        if ($failedCount >= self::FAILED_TX_THRESHOLD) {
            $riskScore += 35;
            $reasons[] = sprintf(
                'Multiple failed transactions detected (%d failures in the last %d minutes)',
                $failedCount,
                self::FAILED_TX_WINDOW_MINUTES
            );
        }

        // Rule 2: Unusual transaction amount vs user history
        $avgAmount = $this->getUserHistoricalAverageAmount($userId);
        if ($avgAmount > 0 && $amount > ($avgAmount * self::AMOUNT_SPIKE_MULTIPLIER)) {
            $riskScore += 30;
            $reasons[] = sprintf(
                'Transaction amount (%.2f) exceeds %.1fx user historical average (%.2f)',
                $amount,
                self::AMOUNT_SPIKE_MULTIPLIER,
                $avgAmount
            );
        }

        // Rule 3: New device + high-value transaction
        if ($deviceId !== '' && $amount >= self::HIGH_VALUE_NGN_THRESHOLD && $this->isNewDevice($userId, $deviceId)) {
            $riskScore += 40;
            $reasons[] = sprintf(
                'High-value transaction (%.2f) initiated from unrecognized device (%s)',
                $amount,
                substr($deviceId, 0, 16)
            );
        }

        // Rule 4: IP geolocation mismatch
        if ($countryCode !== '' && $this->hasGeoMismatch($userId, $countryCode)) {
            $riskScore += 35;
            $reasons[] = sprintf(
                'IP geolocation mismatch: activity detected from %s shortly after different country',
                $countryCode
            );
        }

        // Rule 5: Rapid account switching from the same IP or device
        $distinctAccounts = $this->trackAndCountAccountsForFingerprint($ipAddress, $deviceId, $userId);
        if ($distinctAccounts >= self::RAPID_ACCOUNT_SWITCH_THRESHOLD) {
            $riskScore += 45;
            $reasons[] = sprintf(
                'Rapid account switching detected (%d accounts from same IP/device within 15 minutes)',
                $distinctAccounts
            );
        }

        $riskScore = min(100, $riskScore);
        $flagged   = $riskScore >= self::REVIEW_SCORE_THRESHOLD;
        $action    = match (true) {
            $riskScore >= self::HOLD_SCORE_THRESHOLD   => 'hold',
            $riskScore >= self::REVIEW_SCORE_THRESHOLD => 'review',
            default                                    => 'allow',
        };

        $result = [
            'flagged'      => $flagged,
            'action'       => $action,
            'risk_score'   => $riskScore,
            'reasons'      => $reasons,
            'evaluated_at' => now()->toIso8601String(),
        ];

        if ($flagged) {
            $this->recordFraudAlert($context, $result);
        }

        // Record latest geo for future comparison
        if ($countryCode !== '' && $userId !== '') {
            Cache::put("fraud:last_geo:{$userId}", [
                'country' => $countryCode,
                'ip'      => $ipAddress,
                'at'      => now()->timestamp,
            ], 3600);
        }

        return $result;
    }

    /**
     * Record a failed transaction attempt in Redis for velocity tracking.
     */
    public function recordFailedTransaction(int|string $userId): int
    {
        $key = "fraud:failed_tx:{$userId}";
        $count = (int) Cache::get($key, 0) + 1;
        Cache::put($key, $count, self::FAILED_TX_WINDOW_MINUTES * 60);

        return $count;
    }

    /**
     * Register a trusted device for a user.
     */
    public function registerKnownDevice(int|string $userId, string $deviceId): void
    {
        $key = "fraud:devices:{$userId}";
        $devices = Cache::get($key, []);
        if (!in_array($deviceId, $devices, true)) {
            $devices[] = $deviceId;
            Cache::put($key, array_slice($devices, -20), 86400 * 90);
        }
    }

    /**
     * Count recent failed transactions from cache and database.
     */
    protected function countRecentFailedTransactions(string $userId): int
    {
        $cachedCount = (int) Cache::get("fraud:failed_tx:{$userId}", 0);

        $dbCount = 0;
        if ($userId !== '' && Schema::hasTable('transactions')) {
            $dbCount = DB::table('transactions')
                ->where('user_id', $userId)
                ->where('status', 'failed')
                ->where('created_at', '>=', now()->subMinutes(self::FAILED_TX_WINDOW_MINUTES))
                ->count();
        }

        return max($cachedCount, $dbCount);
    }

    /**
     * Compute user's average completed transaction amount over the past 90 days.
     */
    protected function getUserHistoricalAverageAmount(string $userId): float
    {
        if ($userId === '' || !Schema::hasTable('transactions')) {
            return 0.0;
        }

        $stats = DB::table('transactions')
            ->where('user_id', $userId)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subDays(90))
            ->selectRaw('COUNT(*) as tx_count, AVG(amount) as avg_amount')
            ->first();

        // Need at least 3 historical transactions to establish a reliable baseline
        if (!$stats || (int) $stats->tx_count < 3) {
            return 0.0;
        }

        return (float) $stats->avg_amount;
    }

    /**
     * Check if a device identifier has not been previously associated with the user.
     */
    protected function isNewDevice(string $userId, string $deviceId): bool
    {
        $devices = Cache::get("fraud:devices:{$userId}", []);

        return !in_array($deviceId, $devices, true);
    }

    /**
     * Check if user's country changed within the last hour (impossible travel heuristic).
     */
    protected function hasGeoMismatch(string $userId, string $currentCountry): bool
    {
        $lastGeo = Cache::get("fraud:last_geo:{$userId}");

        if (!is_array($lastGeo) || empty($lastGeo['country'])) {
            return false;
        }

        return strtoupper((string) $lastGeo['country']) !== $currentCountry;
    }

    /**
     * Track distinct user IDs operating from the same IP or device within 15 minutes.
     */
    protected function trackAndCountAccountsForFingerprint(string $ipAddress, string $deviceId, string $userId): int
    {
        if ($userId === '') {
            return 0;
        }

        $maxDistinct = 1;
        $fingerprints = array_filter([
            $ipAddress !== '' ? 'ip:' . hash('sha256', $ipAddress) : null,
            $deviceId !== '' ? 'dev:' . hash('sha256', $deviceId) : null,
        ]);

        foreach ($fingerprints as $fp) {
            $key = "fraud:acct_switch:{$fp}";
            $users = Cache::get($key, []);
            if (!in_array($userId, $users, true)) {
                $users[] = $userId;
                Cache::put($key, $users, self::RAPID_ACCOUNT_SWITCH_WINDOW_SECONDS);
            }
            $maxDistinct = max($maxDistinct, count($users));
        }

        return $maxDistinct;
    }

    /**
     * Persist flagged fraud event to audit_logs and notify compliance team.
     */
    protected function recordFraudAlert(array $context, array $result): void
    {
        Log::warning('FraudDetectionService flagged suspicious transaction', [
            'user_id'        => $context['user_id'] ?? null,
            'transaction_id' => $context['transaction_id'] ?? null,
            'amount'         => $context['amount'] ?? null,
            'action'         => $result['action'],
            'risk_score'     => $result['risk_score'],
            'reasons'        => $result['reasons'],
        ]);

        // Write to audit_logs table if present
        if (Schema::hasTable('audit_logs')) {
            $columns = Schema::getColumnListing('audit_logs');
            $rawUserId = $context['user_id'] ?? null;
            $safeUserId = ($rawUserId && Schema::hasTable('users') && DB::table('users')->where('id', $rawUserId)->exists())
                ? $rawUserId
                : null;
            $record = array_filter([
                'user_id'     => $safeUserId,
                'action'      => 'fraud_alert:' . $result['action'],
                'model_type'  => 'transaction',
                'model_id'    => $context['transaction_id'] ?? null,
                'entity_type' => 'transaction',
                'entity_id'   => $context['transaction_id'] ?? null,
                'ip_address'  => $context['ip_address'] ?? null,
                'new_values'  => json_encode([
                    'risk_score' => $result['risk_score'],
                    'action'     => $result['action'],
                    'reasons'    => $result['reasons'],
                    'amount'     => $context['amount'] ?? null,
                ]),
                'metadata'    => json_encode([
                    'risk_score' => $result['risk_score'],
                    'action'     => $result['action'],
                    'reasons'    => $result['reasons'],
                    'amount'     => $context['amount'] ?? null,
                ]),
                'created_at'  => now(),
                'updated_at'  => now(),
            ], fn ($v, $k) => in_array($k, $columns, true), ARRAY_FILTER_USE_BOTH);

            DB::table('audit_logs')->insert($record);
        }

        // Create compliance notification if notifications table exists
        $this->notifyComplianceTeam($context, $result);
    }

    /**
     * Notify compliance/admin team about the fraud alert.
     */
    protected function notifyComplianceTeam(array $context, array $result): void
    {
        Log::channel(config('logging.default'))->alert('COMPLIANCE_FRAUD_ALERT', [
            'user_id'    => $context['user_id'] ?? null,
            'action'     => $result['action'],
            'risk_score' => $result['risk_score'],
            'reasons'    => $result['reasons'],
        ]);

        if (!Schema::hasTable('notifications') || !Schema::hasTable('users')) {
            return;
        }

        $columns = Schema::getColumnListing('notifications');
        $admins = DB::table('users')
            ->when(Schema::hasColumn('users', 'role'), fn ($q) => $q->whereIn('role', ['super_admin', 'admin', 'compliance']))
            ->limit(10)
            ->pluck('id');

        foreach ($admins as $adminId) {
            $row = array_filter([
                'user_id'    => $adminId,
                'type'       => 'fraud_alert',
                'title'      => 'Suspicious Transaction Flagged (' . strtoupper($result['action']) . ')',
                'message'    => implode('; ', $result['reasons']),
                'data'       => json_encode([
                    'target_user_id' => $context['user_id'] ?? null,
                    'risk_score'     => $result['risk_score'],
                    'action'         => $result['action'],
                    'reasons'        => $result['reasons'],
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
