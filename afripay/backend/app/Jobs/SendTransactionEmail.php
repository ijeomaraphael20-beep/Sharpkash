<?php

namespace App\Jobs;

use App\Models\Transaction;
use App\Notifications\TransactionNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * SendTransactionEmail
 *
 * Queued notification job that delivers transactional email & database alerts
 * via `App\Notifications\TransactionNotification`.
 */
class SendTransactionEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var int[] */
    public array $backoff = [15, 60, 180];

    public function __construct(
        public readonly int $transactionId,
        public readonly string $eventType = 'completed',
        public readonly string $note = ''
    ) {
        $this->onQueue('notifications');
    }

    public function handle(): void
    {
        $transaction = Transaction::with('user')->find($this->transactionId);

        if (! $transaction || ! $transaction->user) {
            Log::warning('[Job:SendTransactionEmail] Transaction or user missing', [
                'transaction_id' => $this->transactionId,
            ]);

            return;
        }

        $transaction->user->notify(new TransactionNotification($transaction, $this->eventType, $this->note));

        Log::info('[Job:SendTransactionEmail] Transaction notification dispatched', [
            'transaction_id' => $transaction->id,
            'user_id' => $transaction->user_id,
            'event_type' => $this->eventType,
        ]);
    }
}
