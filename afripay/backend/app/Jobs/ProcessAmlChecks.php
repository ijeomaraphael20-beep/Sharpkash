<?php

namespace App\Jobs;

use App\Contracts\CryptoProviderInterface;
use App\Models\Transaction;
use App\Services\Compliance\AmlService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * ProcessAmlChecks
 *
 * Asynchronous compliance worker that evaluates a transaction against
 * SharpKash's CBN/NFIU Anti-Money Laundering rules via `AmlService::monitorTransaction`.
 * Records any compliance flags onto the transaction's metadata for human review
 * without auto-blocking completed customer funds.
 */
class ProcessAmlChecks implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var int[] */
    public array $backoff = [15, 60, 300];

    public function __construct(public readonly int $transactionId)
    {
        $this->onQueue('compliance');
    }

    public function handle(AmlService $amlService, CryptoProviderInterface $cryptoProvider): void
    {
        $transaction = Transaction::with('user')->find($this->transactionId);

        if (! $transaction) {
            Log::warning('[Job:ProcessAmlChecks] Transaction not found', ['transaction_id' => $this->transactionId]);

            return;
        }

        $metadata = is_array($transaction->metadata) ? $transaction->metadata : [];
        $usdtEquivalent = $this->resolveUsdtEquivalent($transaction, $cryptoProvider);

        $result = $amlService->monitorTransaction([
            'user_id' => $transaction->user_id,
            'transaction_id' => $transaction->id,
            'amount' => (float) $transaction->amount,
            'currency' => strtoupper((string) $transaction->currency_code),
            'type' => (string) $transaction->type,
            'beneficiary_id' => $metadata['recipient_id'] ?? $metadata['bank_account_id'] ?? null,
            'usdt_equivalent' => $usdtEquivalent,
            'account_created_at' => $transaction->user?->created_at,
        ]);

        if ($result['flagged']) {
            $metadata['aml_flagged'] = true;
            $metadata['aml_review_level'] = $result['review_level'];
            $metadata['aml_flags'] = $result['flags'];
            $metadata['aml_checked_at'] = now()->toIso8601String();

            $transaction->metadata = $metadata;
            $transaction->save();

            Log::warning('[Job:ProcessAmlChecks] Transaction flagged for compliance review', [
                'transaction_id' => $transaction->id,
                'reference' => $transaction->reference,
                'review_level' => $result['review_level'],
                'flag_count' => count($result['flags']),
            ]);
        } else {
            Log::info('[Job:ProcessAmlChecks] Transaction passed AML screening', [
                'transaction_id' => $transaction->id,
                'reference' => $transaction->reference,
            ]);
        }
    }

    protected function resolveUsdtEquivalent(Transaction $transaction, CryptoProviderInterface $cryptoProvider): ?float
    {
        $currency = strtoupper((string) $transaction->currency_code);

        if (! str_contains(strtolower((string) $transaction->type), 'crypto')) {
            return null;
        }

        if (in_array($currency, ['USDT', 'USDC', 'USD'], true)) {
            return (float) $transaction->amount;
        }

        try {
            $prices = $cryptoProvider->getAssetPrices([$currency]);
            if (isset($prices[$currency]['usd'])) {
                return round(((float) $transaction->amount) * ((float) $prices[$currency]['usd']), 2);
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }
}
