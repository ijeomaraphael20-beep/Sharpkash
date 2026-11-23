<?php

namespace App\Services;

use App\Events\TransactionCompleted;
use App\Events\TransactionFailed;
use App\Models\Transaction;
use App\Models\TransactionFee;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class TransactionService
{
    private const SCALE = 8;

    public function __construct(
        protected readonly LedgerService $ledgerService
    ) {}

    /**
     * Create a transaction idempotently. If a transaction with the given
     * idempotency_key already exists, return it without creating a duplicate.
     */
    public function create(array $data): Transaction
    {
        $idempotencyKey = $data['idempotency_key'] ?? (string) Str::uuid();

        $existing = Transaction::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        $amount    = $this->ledgerService->normalizeAmount($data['amount']);
        $fee       = $this->ledgerService->normalizeAmount($data['fee'] ?? '0');
        $netAmount = $data['net_amount'] ?? bcsub($amount, $fee, self::SCALE);

        return DB::transaction(function () use ($data, $idempotencyKey, $amount, $fee, $netAmount) {
            $tx = Transaction::create([
                'uuid'               => (string) Str::uuid(),
                'user_id'            => $data['user_id'],
                'type'               => $data['type'],
                'status'             => $data['status'] ?? 'pending',
                'amount'             => $amount,
                'fee'                => $fee,
                'net_amount'         => $this->ledgerService->normalizeAmount($netAmount),
                'currency_code'      => strtoupper($data['currency_code'] ?? 'NGN'),
                'description'        => $data['description'] ?? null,
                'reference'          => $data['reference'] ?? ('AFP-' . strtoupper(Str::random(12))),
                'idempotency_key'    => $idempotencyKey,
                'from_wallet_id'     => $data['from_wallet_id'] ?? null,
                'to_wallet_id'       => $data['to_wallet_id'] ?? null,
                'provider_reference' => $data['provider_reference'] ?? null,
                'provider_response'  => $data['provider_response'] ?? null,
                'metadata'           => $data['metadata'] ?? null,
            ]);

            if (bccomp($fee, '0', self::SCALE) > 0) {
                TransactionFee::create([
                    'transaction_id' => $tx->id,
                    'fee_type'       => $data['fee_type'] ?? 'platform_fee',
                    'amount'         => $fee,
                    'currency_code'  => $tx->currency_code,
                    'description'    => $data['fee_description'] ?? 'Platform transaction fee',
                ]);
            }

            return $tx;
        });
    }

    public function update(Transaction $transaction, array $attributes): Transaction
    {
        $transaction->fill($attributes);
        $transaction->save();
        return $transaction->fresh();
    }

    public function complete(Transaction $transaction, ?string $providerReference = null, ?array $providerResponse = null): Transaction
    {
        $transaction->status       = 'completed';
        $transaction->completed_at = now();

        if ($providerReference !== null) {
            $transaction->provider_reference = $providerReference;
        }
        if ($providerResponse !== null) {
            $transaction->provider_response = $providerResponse;
        }

        $transaction->save();

        event(new TransactionCompleted($transaction));

        return $transaction;
    }

    public function fail(Transaction $transaction, string $reason, ?array $providerResponse = null): Transaction
    {
        $transaction->status        = 'failed';
        $transaction->failed_at     = now();
        $transaction->failed_reason = $reason;

        if ($providerResponse !== null) {
            $transaction->provider_response = $providerResponse;
        }

        $transaction->save();

        event(new TransactionFailed($transaction, $reason));

        return $transaction;
    }

    /**
     * Reverse a completed transaction by posting counter ledger entries and
     * syncing affected wallets atomically. Original ledger entries remain immutable.
     */
    public function reverse(Transaction $transaction, string $reason, ?User $actor = null): Transaction
    {
        if ($transaction->status !== 'completed') {
            throw new RuntimeException('Only completed transactions can be reversed.');
        }

        return DB::transaction(function () use ($transaction, $reason, $actor) {
            /** @var Transaction $lockedTx */
            $lockedTx = Transaction::where('id', $transaction->id)->lockForUpdate()->firstOrFail();

            if ($lockedTx->status === 'reversed') {
                throw new RuntimeException('Transaction has already been reversed.');
            }

            $reversal = Transaction::create([
                'uuid'            => (string) Str::uuid(),
                'user_id'         => $lockedTx->user_id,
                'type'            => 'reversal',
                'status'          => 'completed',
                'amount'          => $lockedTx->amount,
                'fee'             => '0.00000000',
                'net_amount'      => $lockedTx->amount,
                'currency_code'   => $lockedTx->currency_code,
                'description'     => "Reversal of {$lockedTx->reference}: {$reason}",
                'reference'       => 'REV-' . strtoupper(Str::random(12)),
                'idempotency_key' => 'rev-' . $lockedTx->uuid,
                'from_wallet_id'  => $lockedTx->to_wallet_id,
                'to_wallet_id'    => $lockedTx->from_wallet_id,
                'metadata'        => [
                    'original_transaction_id' => $lockedTx->id,
                    'original_reference'      => $lockedTx->reference,
                    'reason'                  => $reason,
                    'reversed_by'             => $actor?->id,
                ],
                'completed_at'    => now(),
            ]);

            $this->ledgerService->reverseEntries($lockedTx, $reversal, $reason);

            // Sync affected wallets from authoritative ledger balances
            $walletIds = array_values(array_filter([$lockedTx->from_wallet_id, $lockedTx->to_wallet_id]));
            if (!empty($walletIds)) {
                sort($walletIds);
                $wallets = Wallet::whereIn('id', $walletIds)->orderBy('id')->lockForUpdate()->get();
                foreach ($wallets as $wallet) {
                    if ($wallet->ledgerAccount) {
                        $wallet->balance = $this->ledgerService->getBalance($wallet->ledgerAccount);
                        $wallet->save();
                    }
                }
            }

            $lockedTx->status   = 'reversed';
            $lockedTx->metadata = array_merge($lockedTx->metadata ?? [], [
                'reversal_transaction_id' => $reversal->id,
                'reversal_reference'      => $reversal->reference,
                'reversal_reason'         => $reason,
            ]);
            $lockedTx->save();

            return $reversal;
        });
    }
}
