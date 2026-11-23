<?php

namespace App\Console\Commands;

use App\Models\ReconciliationRecord;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * GenerateReportsCommand (`afripay:generate-reports`)
 *
 * Aggregates daily financial volume, revenue (fees), transaction counts by type/status,
 * new user signups, and open reconciliation discrepancies, saving a JSON report artifact
 * to `storage/app/reports/daily-YYYY-MM-DD.json`.
 *
 * Environment Variables:
 *   FILESYSTEM_DISK=local|s3
 */
class GenerateReportsCommand extends Command
{
    protected $signature = 'afripay:generate-reports
        {--date= : Report date in YYYY-MM-DD format (defaults to yesterday)}
        {--save : Persist JSON report to storage/app/reports/}';

    protected $description = 'Generate daily AfriPay financial summary report';

    public function handle(): int
    {
        $dateInput = $this->option('date');
        $reportDate = $dateInput ? Carbon::parse((string) $dateInput) : now()->subDay();
        $start = $reportDate->copy()->startOfDay();
        $end = $reportDate->copy()->endOfDay();

        $this->info("Generating AfriPay daily financial summary for {$reportDate->toDateString()}...");

        $byType = Transaction::query()
            ->select([
                'type',
                'currency_code',
                DB::raw('COUNT(*) as tx_count'),
                DB::raw("SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count"),
                DB::raw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count"),
                DB::raw("SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as completed_volume"),
                DB::raw("SUM(CASE WHEN status = 'completed' THEN fee ELSE 0 END) as fee_revenue"),
            ])
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('type', 'currency_code')
            ->orderBy('type')
            ->get();

        $totalTransactions = (int) $byType->sum('tx_count');
        $totalCompleted = (int) $byType->sum('completed_count');
        $totalFailed = (int) $byType->sum('failed_count');
        $totalVolume = round((float) $byType->sum('completed_volume'), 2);
        $totalFeeRevenue = round((float) $byType->sum('fee_revenue'), 2);

        $newUsers = User::whereBetween('created_at', [$start, $end])->count();
        $openDiscrepancies = ReconciliationRecord::where('status', 'discrepancy')->count();

        $report = [
            'report_date' => $reportDate->toDateString(),
            'generated_at' => now()->toIso8601String(),
            'summary' => [
                'total_transactions' => $totalTransactions,
                'completed_transactions' => $totalCompleted,
                'failed_transactions' => $totalFailed,
                'completed_volume_total' => $totalVolume,
                'fee_revenue_total' => $totalFeeRevenue,
                'new_users' => $newUsers,
                'open_reconciliation_discrepancies' => $openDiscrepancies,
            ],
            'breakdown' => $byType->map(static fn ($row): array => [
                'type' => $row->type,
                'currency' => $row->currency_code,
                'count' => (int) $row->tx_count,
                'completed' => (int) $row->completed_count,
                'failed' => (int) $row->failed_count,
                'volume' => round((float) $row->completed_volume, 2),
                'fee_revenue' => round((float) $row->fee_revenue, 2),
            ])->values()->all(),
        ];

        $this->table(
            ['Metric', 'Value'],
            [
                ['Date', $report['report_date']],
                ['Total Transactions', $totalTransactions],
                ['Completed / Failed', "{$totalCompleted} / {$totalFailed}"],
                ['Completed Volume', number_format($totalVolume, 2)],
                ['Fee Revenue', number_format($totalFeeRevenue, 2)],
                ['New Users', $newUsers],
                ['Open Discrepancies', $openDiscrepancies],
            ]
        );

        if ($byType->isNotEmpty()) {
            $this->table(
                ['Type', 'Currency', 'Total', 'Completed', 'Failed', 'Volume', 'Fees'],
                array_map(static fn (array $r): array => [
                    $r['type'],
                    $r['currency'],
                    $r['count'],
                    $r['completed'],
                    $r['failed'],
                    number_format($r['volume'], 2),
                    number_format($r['fee_revenue'], 2),
                ], $report['breakdown'])
            );
        }

        if ($this->option('save') || ! $this->input->isInteractive()) {
            $path = 'reports/daily-' . $reportDate->toDateString() . '.json';
            Storage::disk('local')->put($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            $this->info("Saved daily report to storage/app/{$path}");
        }

        Log::info('[Command:afripay:generate-reports] Daily financial summary generated', $report['summary']);

        return self::SUCCESS;
    }
}
