<?php

namespace App\Console\Commands;

use App\Contracts\PaymentProviderInterface;
use App\Jobs\ReconcileTransactions;
use App\Models\ReconciliationRecord;
use App\Services\TransactionService;
use App\Services\WalletService;
use Illuminate\Console\Command;

/**
 * ReconcileTransactionsCommand (`afripay:reconcile`)
 *
 * Scans stale pending/processing deposits and withdrawals against the active
 * payment gateway, settles missed webhooks, and records discrepancies.
 *
 * Environment Variables:
 *   PLATFORM_SANDBOX_MODE=true|false
 *   PAYMENT_PROVIDER=mock|paystack|flutterwave
 */
class ReconcileTransactionsCommand extends Command
{
    protected $signature = 'afripay:reconcile
        {--minutes=15 : Only reconcile pending transactions older than N minutes}
        {--limit=100 : Maximum transactions to reconcile per run}
        {--queue : Dispatch to queue worker instead of running synchronously}';

    protected $description = 'Run transaction reconciliation for pending deposits and withdrawals against external payment providers';

    public function handle(
        PaymentProviderInterface $paymentProvider,
        WalletService $walletService,
        TransactionService $transactionService
    ): int {
        $minutes = max(1, (int) $this->option('minutes'));
        $limit = max(1, (int) $this->option('limit'));

        $this->info("Starting AfriPay transaction reconciliation (older than {$minutes}m, limit {$limit})...");

        if ($this->option('queue')) {
            ReconcileTransactions::dispatch($minutes, $limit);
            $this->info('ReconcileTransactions job dispatched to queue.');

            return self::SUCCESS;
        }

        $job = new ReconcileTransactions($minutes, $limit);
        $job->handle($paymentProvider, $walletService, $transactionService);

        $discrepancies = ReconciliationRecord::where('status', 'discrepancy')->count();
        $matchedToday = ReconciliationRecord::where('status', 'matched')
            ->whereDate('updated_at', today())
            ->count();

        $this->table(
            ['Metric', 'Count'],
            [
                ['Matched Today', $matchedToday],
                ['Open Discrepancies', $discrepancies],
            ]
        );

        if ($discrepancies > 0) {
            $this->warn("Attention: {$discrepancies} unresolved reconciliation discrepancy record(s) require admin review.");
        }

        $this->info('Transaction reconciliation completed.');

        return self::SUCCESS;
    }
}
