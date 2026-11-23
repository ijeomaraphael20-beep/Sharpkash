<?php

namespace App\Jobs;

use App\Contracts\CryptoProviderInterface;
use App\Models\CryptoWithdrawal;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * ProcessCryptoWithdrawal
 *
 * Submits a pending CryptoWithdrawal record to the active CryptoProviderInterface
 * custody adapter, records the resulting blockchain transaction hash, updates
 * transaction status, and dispatches AML and customer notification jobs.
 */
class ProcessCryptoWithdrawal implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var int[] */
    public array $backoff = [30, 120, 600];

    public function __construct(public readonly int $cryptoWithdrawalId)
    {
        $this->onQueue('crypto');
    }

    public function handle(CryptoProviderInterface $cryptoProvider, TransactionService $transactionService): void
    {
        $withdrawal = CryptoWithdrawal::with(['asset', 'user', 'transaction'])->find($this->cryptoWithdrawalId);

        if (! $withdrawal) {
            Log::warning('[Job:ProcessCryptoWithdrawal] CryptoWithdrawal not found', ['id' => $this->cryptoWithdrawalId]);

            return;
        }

        if (in_array($withdrawal->status, ['completed', 'confirmed', 'broadcasted', 'failed'], true)) {
            return;
        }

        $symbol = strtoupper((string) ($withdrawal->asset?->symbol ?? 'USDT'));
        $reference = (string) ($withdrawal->transaction?->reference ?? ('CWDR-' . $withdrawal->id));

        $withdrawal->status = 'processing';
        $withdrawal->save();

        try {
            $result = $cryptoProvider->initiateWithdrawal([
                'symbol' => $symbol,
                'network' => (string) $withdrawal->network,
                'amount' => (float) $withdrawal->amount,
                'address' => (string) $withdrawal->to_address,
                'reference' => $reference,
                'user_id' => (string) $withdrawal->user_id,
            ]);

            $withdrawal->blockchain_txhash = (string) ($result['txhash'] ?? '');
            $withdrawal->status = in_array($result['status'] ?? '', ['confirmed', 'completed'], true)
                ? 'completed'
                : 'broadcasted';
            $withdrawal->save();

            if ($withdrawal->transaction instanceof Transaction) {
                $tx = $withdrawal->transaction;
                if ($withdrawal->status === 'completed') {
                    $transactionService->complete($tx, $withdrawal->blockchain_txhash, $result);
                } else {
                    $tx->provider_reference = $withdrawal->blockchain_txhash;
                    $tx->provider_response = $result;
                    $tx->save();
                }

                ProcessAmlChecks::dispatch($tx->id);
                SendTransactionEmail::dispatch($tx->id, 'withdrawal_processed', "TX Hash: {$withdrawal->blockchain_txhash}");
            }

            Log::info('[Job:ProcessCryptoWithdrawal] Withdrawal broadcasted', [
                'crypto_withdrawal_id' => $withdrawal->id,
                'symbol' => $symbol,
                'txhash' => $withdrawal->blockchain_txhash,
                'status' => $withdrawal->status,
            ]);
        } catch (Throwable $e) {
            Log::error('[Job:ProcessCryptoWithdrawal] Custody submission failed', [
                'crypto_withdrawal_id' => $withdrawal->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function failed(Throwable $exception): void
    {
        $withdrawal = CryptoWithdrawal::with('transaction')->find($this->cryptoWithdrawalId);
        if (! $withdrawal) {
            return;
        }

        $withdrawal->status = 'failed';
        $withdrawal->save();

        if ($withdrawal->transaction instanceof Transaction) {
            app(TransactionService::class)->fail($withdrawal->transaction, 'Crypto custody error: ' . $exception->getMessage());
            SendTransactionEmail::dispatch($withdrawal->transaction->id, 'failed', 'Your crypto withdrawal could not be processed.');
        }

        Log::error('[Job:ProcessCryptoWithdrawal] Marked withdrawal failed after retries', [
            'crypto_withdrawal_id' => $this->cryptoWithdrawalId,
            'error' => $exception->getMessage(),
        ]);
    }
}
