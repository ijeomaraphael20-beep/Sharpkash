<?php

namespace App\Jobs;

use App\Events\TransactionFailed;
use App\Events\WithdrawalProcessed;
use App\Models\Transaction;
use App\Models\WebhookEvent;
use App\Models\Withdrawal;
use App\Services\TransactionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * ProcessTransferWebhook
 *
 * Asynchronous queue worker that processes outbound payout/transfer webhooks
 * (`transfer.success`, `transfer.failed`, `transfer.reversed`).
 * - On success: marks Transaction and Withdrawal completed, notifies user.
 * - On failure/reversal: reverses wallet debit via double-entry ledger, marks failed, notifies user.
 */
class ProcessTransferWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var int[] */
    public array $backoff = [10, 60, 300];

    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public readonly array $payload,
        public readonly ?int $webhookEventId = null
    ) {
        $this->onQueue('webhooks');
    }

    public function handle(TransactionService $transactionService): void
    {
        $reference = (string) ($this->payload['reference'] ?? '');
        $event = strtolower((string) ($this->payload['event'] ?? ''));

        if ($reference === '') {
            $this->markWebhookFailed('Transfer webhook missing reference.');

            return;
        }

        $transaction = Transaction::where('reference', $reference)
            ->orWhere('provider_reference', $reference)
            ->first();

        if (! $transaction) {
            Log::warning('[Job:ProcessTransferWebhook] Transaction not found', [
                'reference' => $reference,
                'event' => $event,
            ]);
            $this->markWebhookFailed("Transaction not found for reference: {$reference}");

            return;
        }

        if (in_array($transaction->status, ['completed', 'reversed', 'failed'], true)) {
            $this->markWebhookProcessed();

            return;
        }

        $withdrawal = Withdrawal::where('transaction_id', $transaction->id)->first();
        $isSuccess = $event === 'transfer.success' || in_array(strtolower((string) ($this->payload['status'] ?? '')), ['success', 'successful'], true);

        if ($isSuccess) {
            DB::transaction(function () use ($transaction, $withdrawal, $transactionService): void {
                $lockedTx = Transaction::where('id', $transaction->id)->lockForUpdate()->firstOrFail();
                if ($lockedTx->status === 'completed') {
                    return;
                }

                $completedTx = $transactionService->complete(
                    $lockedTx,
                    (string) ($this->payload['provider_id'] ?? $lockedTx->provider_reference ?? $lockedTx->reference),
                    $this->payload['raw'] ?? $this->payload
                );

                if ($withdrawal) {
                    $withdrawal->status = 'completed';
                    $withdrawal->processed_at = now();
                    $withdrawal->provider_response = $this->payload['raw'] ?? $this->payload;
                    $withdrawal->save();

                    event(new WithdrawalProcessed($completedTx, $withdrawal));
                }
            });

            SendTransactionEmail::dispatch($transaction->id, 'withdrawal_processed');
        } else {
            $failureReason = (string) ($this->payload['raw']['reason'] ?? $this->payload['raw']['complete_message'] ?? "Transfer {$event}");

            DB::transaction(function () use ($transaction, $withdrawal, $transactionService, $failureReason): void {
                $lockedTx = Transaction::where('id', $transaction->id)->lockForUpdate()->firstOrFail();
                if (in_array($lockedTx->status, ['failed', 'reversed'], true)) {
                    return;
                }

                // Trigger compensating reversal entries if ledger entries were already posted
                if ($lockedTx->ledgerEntries()->exists()) {
                    $lockedTx->status = 'completed';
                    $lockedTx->save();
                    $transactionService->reverse($lockedTx, $failureReason);
                }

                $failedTx = $transactionService->fail($lockedTx, $failureReason);

                if ($withdrawal) {
                    $withdrawal->status = 'failed';
                    $withdrawal->failure_reason = $failureReason;
                    $withdrawal->provider_response = $this->payload['raw'] ?? $this->payload;
                    $withdrawal->save();
                }

                event(new TransactionFailed($failedTx, $failureReason));
            });

            SendTransactionEmail::dispatch($transaction->id, 'failed', $failureReason);
        }

        $this->markWebhookProcessed();

        Log::info('[Job:ProcessTransferWebhook] Transfer webhook processed', [
            'transaction_id' => $transaction->id,
            'reference' => $reference,
            'event' => $event,
            'success' => $isSuccess,
        ]);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('[Job:ProcessTransferWebhook] Job failed', [
            'webhook_event_id' => $this->webhookEventId,
            'reference' => $this->payload['reference'] ?? null,
            'error' => $exception->getMessage(),
        ]);
        $this->markWebhookFailed($exception->getMessage());
    }

    protected function markWebhookProcessed(): void
    {
        if ($this->webhookEventId === null) {
            return;
        }

        WebhookEvent::where('id', $this->webhookEventId)->update([
            'status' => 'processed',
            'processed_at' => now(),
            'error_message' => null,
        ]);
    }

    protected function markWebhookFailed(string $reason): void
    {
        if ($this->webhookEventId === null) {
            return;
        }

        WebhookEvent::where('id', $this->webhookEventId)->update([
            'status' => 'failed',
            'error_message' => mb_substr($reason, 0, 1000),
        ]);
    }
}
