<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\CryptoOrder;
use App\Models\FlightBooking;
use App\Models\KycVerification;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $totalUsers      = User::count();
        $activeUsers     = User::where('status', 'active')->count();
        $newUsersToday   = User::whereDate('created_at', today())->count();
        $totalTx         = Transaction::count();
        $txToday         = Transaction::whereDate('created_at', today())->count();
        $totalVolume     = Transaction::where('status', 'completed')->sum('amount');
        $totalRevenue    = Transaction::where('status', 'completed')->sum('fee');
        $pendingKyc      = KycVerification::whereIn('status', ['pending', 'processing'])->count();
        $pendingCrypto   = CryptoOrder::whereIn('status', ['pending', 'processing'])->count();
        $totalFlights    = FlightBooking::count();

        return $this->success([
            'total_users'         => $totalUsers,
            'active_users'        => $activeUsers,
            'new_users_today'     => $newUsersToday,
            'total_transactions'  => $totalTx,
            'transactions_today'  => $txToday,
            'total_volume'        => bcadd((string) $totalVolume, '0', 8),
            'total_revenue'       => bcadd((string) $totalRevenue, '0', 8),
            'pending_kyc'         => $pendingKyc,
            'pending_crypto'      => $pendingCrypto,
            'total_flights'       => $totalFlights,
        ]);
    }

    public function stats(Request $request): JsonResponse
    {
        $days = min(90, max(7, (int) $request->input('days', 30)));
        $from = now()->subDays($days)->startOfDay();

        $dailyVolume = Transaction::where('status', 'completed')
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count, SUM(amount) as volume, SUM(fee) as revenue')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $byType = Transaction::where('status', 'completed')
            ->where('created_at', '>=', $from)
            ->selectRaw('type, COUNT(*) as count, SUM(amount) as volume')
            ->groupBy('type')
            ->get();

        return $this->success([
            'period_days'  => $days,
            'daily_volume' => $dailyVolume,
            'by_type'      => $byType,
        ]);
    }

    public function revenue(Request $request): JsonResponse
    {
        $from = $request->input('date_from', now()->startOfMonth()->toDateString());
        $to   = $request->input('date_to', now()->toDateString());

        $totalFees = Transaction::where('status', 'completed')
            ->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->sum('fee');

        $byType = Transaction::where('status', 'completed')
            ->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->selectRaw('type, currency_code, SUM(fee) as revenue, COUNT(*) as count')
            ->groupBy('type', 'currency_code')
            ->get();

        return $this->success([
            'date_from'     => $from,
            'date_to'       => $to,
            'total_revenue' => bcadd((string) $totalFees, '0', 8),
            'breakdown'     => $byType,
        ]);
    }
}
