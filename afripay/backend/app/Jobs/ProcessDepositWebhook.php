<?php

namespace App\Jobs;

use App\Contracts\PaymentProviderInterface;
use App\Models\Transaction;
use App\Models\WebhookEvent;
use App\Services\WalletService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * ProcessDepositWebhook
 *
 * Asynchronous queue worker that processes verified deposit webhooks (Paystack / Flutterwave):
 * 1. Locates the pending deposit Transaction by reference / provider_reference
 * 2. Cross-verifies the transaction with the configured PaymentProviderInterface when not in mock mode
 * 3. Atomically credits the user's wallet via WalletService::creditDeposit (idempotent & locked)
 * 4. Marks WebhookEvent as processed and triggers AML + Email/SMS notifications
 */
class ProcessDepositWebhook implements ShouldQueue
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

    public function handle(WalletService $walletService, PaymentProviderInterface $paymentProvider): void
    {
        $reference = (string) ($this->payload['reference'] ?? '');
        $provider = (string) ($this->payload['provider'] ?? 'unknown');

        if ($reference === '') {
            $this->markWebhookFailed('Deposit webhook missing transaction reference.');

            return;
        }

        $transaction = Transaction::where('reference', $reference)
            ->orWhere('provider_reference', $reference)
            ->first();

        if (! $transaction) {
            Log::warning('[Job:ProcessDepositWebhook] Transaction not found for webhook', [
                'provider' => $provider,
                'reference' => $reference,
                'webhook_event_id' => $this->webhookEventId,
            ]);
            $this->markWebhookFailed("Transaction not found for reference: {$reference}");

            return;
        }

        if ($transaction->status === 'completed') {
            $this->markWebhookProcessed();

            return;
        }

        // Server-to-server verification safeguard
        try {
            $verified = $paymentProvider->verifyTransaction($reference);
            if (($verified['status'] ?? '') !== 'success') {
                Log::warning('[Job:ProcessDepositWebhook] Provider verification did not confirm success', [
                    'reference' => $reference,
                    'verified_status' => $verified['status'] ?? 'unknown',
                ]);
                $this->markWebhookFailed('Provider verification status: ' . ($verified['status'] ?? 'unknown'));

                return;
            }
        } catch (Throwable $e) {
            Log::error('[Job:ProcessDepositWebhook] Provider re-verification failed', [
                'reference' => $reference,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }

        $providerRef = (string) ($this->payload['provider_id'] ?? $this->payload['reference'] ?? $reference);
        $creditedTx = $walletService->creditDeposit($transaction, $providerRef);

        $this->markWebhookProcessed();

        // Dispatch downstream compliance & customer notifications
        ProcessAmlChecks::dispatch($creditedTx->id);
        SendTransactionEmail::dispatch($creditedTx->id, 'deposit_received');

        if ($creditedTx->user && ! empty($creditedTx->user->phone)) {
            $amountFormatted = number_format((float) $creditedTx->net_amount, 2);
            SendSmsNotification::dispatch(
                $creditedTx->user->phone,
                "SharpKash: Your deposit of {$creditedTx->currency_code} {$amountFormatted} ({$creditedTx->reference}) has been credited to your wallet."
            );
        }

        Log::info('[Job:ProcessDepositWebhook] Deposit credited successfully', [
            'transaction_id' => $creditedTx->id,
            'reference' => $creditedTx->reference,
            'amount' => $creditedTx->net_amount,
            'currency' => $creditedTx->currency_code,
        ]);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('[Job:ProcessDepositWebhook] Job exhausted retries', [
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
