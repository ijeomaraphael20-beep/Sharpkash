<?php

namespace App\Listeners;

use App\Events\DepositReceived;
use App\Events\TransactionCompleted;
use App\Events\TransactionFailed;
use App\Events\WithdrawalProcessed;
use App\Notifications\TransactionNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendTransactionNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'notifications';

    public function handleCompleted(TransactionCompleted $event): void
    {
        $tx = $event->transaction->loadMissing('user');
        if ($tx->user) {
            $tx->user->notify(new TransactionNotification($tx, 'completed'));
        }
    }

    public function handleFailed(TransactionFailed $event): void
    {
        $tx = $event->transaction->loadMissing('user');
        if ($tx->user) {
            $tx->user->notify(new TransactionNotification($tx, 'failed', $event->reason));
        }
    }

    public function handleDeposit(DepositReceived $event): void
    {
        $tx = $event->transaction->loadMissing('user');
        if ($tx->user) {
            $tx->user->notify(new TransactionNotification($tx, 'deposit_received'));
        }
    }

    public function handleWithdrawal(WithdrawalProcessed $event): void
    {
        $tx = $event->transaction->loadMissing('user');
        if ($tx->user) {
            $tx->user->notify(new TransactionNotification($tx, 'withdrawal_processed'));
        }
    }
}
