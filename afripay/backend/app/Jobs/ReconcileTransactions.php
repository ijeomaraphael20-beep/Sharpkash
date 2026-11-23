<?php

namespace App\Jobs;

use App\Contracts\PaymentProviderInterface;
use App\Models\ReconciliationRecord;
use App\Models\Transaction;
use App\Services\TransactionService;
use App\Services\WalletService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * ReconcileTransactions
 *
 * Scheduled reconciliation worker that scans stale pending/processing deposits
 * and withdrawals older than the configured lookback window (default 15 minutes),
 * queries the external PaymentProviderInterface for authoritative status, settles
 * missed webhooks, and records discrepancies in `reconciliation_records`.
 */
class ReconcileTransactions implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(
        public readonly int $olderThanMinutes = 15,
        public readonly int $limit = 100
    ) {
        $this->onQueue('reconciliation');
    }

    public function handle(
        PaymentProviderInterface $paymentProvider,
        WalletService $walletService,
        TransactionService $transactionService
    ): void {
        $cutoff = now()->subMinutes(max(1, $this->olderThanMinutes));

        $pendingTransactions = Transaction::whereIn('status', ['pending', 'processing'])
            ->whereIn('type', ['deposit', 'withdrawal'])
            ->where('created_at', '<=', $cutoff)
            ->orderBy('created_at')
            ->limit($this->limit)
            ->get();

        $summary = [
            'scanned' => $pendingTransactions->count(),
            'matched' => 0,
            'discrepancies' => 0,
            'settled' => 0,
            'failed' => 0,
            'errors' => 0,
        ];

        foreach ($pendingTransactions as $transaction) {
            $ref = (string) ($transaction->provider_reference ?: $transaction->reference);

            try {
                $providerResult = $transaction->type === 'deposit'
                    ? $paymentProvider->verifyTransaction($ref)
                    : $paymentProvider->verifyTransfer($ref);

                $providerStatus = strtolower((string) ($providerResult['status'] ?? 'pending'));
                $expectedAmount = (float) $transaction->amount;
                // Payment providers return minor units (kobo/cents)
                $actualAmount = round(((float) ($providerResult['amount'] ?? 0)) / 100, 8);
                $difference = round($actualAmount - $expectedAmount, 8);
                $hasMismatch = abs($difference) > 0.01 && $providerStatus === 'success';

                $recordStatus = match (true) {
                    $hasMismatch => 'discrepancy',
                    $providerStatus === 'success' => 'matched',
                    $providerStatus === 'failed' => 'resolved',
                    default => 'pending',
                };

                ReconciliationRecord::updateOrCreate(
                    ['reference' => $transaction->reference, 'type' => $transaction->type],
                    [
                        'expected_amount' => number_format($expectedAmount, 8, '.', ''),
                        'actual_amount' => number_format($actualAmount, 8, '.', ''),
                        'difference' => number_format($difference, 8, '.', ''),
                        'status' => $recordStatus,
                        'notes' => sprintf(
                            'Provider (%s) status: %s',
                            (string) ($providerResult['provider'] ?? 'unknown'),
                            $providerStatus
                        ),
                        'resolved_at' => in_array($recordStatus, ['matched', 'resolved'], true) ? now() : null,
                    ]
                );

                if ($hasMismatch) {
                    $summary['discrepancies']++;
                    Log::warning('[Job:ReconcileTransactions] Amount discrepancy detected', [
                        'reference' => $transaction->reference,
                        'expected' => $expectedAmount,
                        'actual' => $actualAmount,
                        'difference' => $difference,
                    ]);
                    continue;
                }

                if ($providerStatus === 'success') {
                    $summary['matched']++;
                    if ($transaction->type === 'deposit') {
                        $walletService->creditDeposit($transaction, $ref);
                    } else {
                        $transactionService->complete($transaction, $ref, $providerResult);
                    }
                    $summary['settled']++;
                } elseif (in_array($providerStatus, ['failed', 'abandoned'], true)) {
                    $transactionService->fail($transaction, 'Reconciliation confirmed provider failure: ' . $providerStatus);
                    $summary['failed']++;
                }
            } catch (Throwable $e) {
                $summary['errors']++;
                Log::error('[Job:ReconcileTransactions] Failed to reconcile transaction', [
                    'transaction_id' => $transaction->id,
                    'reference' => $transaction->reference,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('[Job:ReconcileTransactions] Reconciliation cycle completed', $summary);
    }
}
