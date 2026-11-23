<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Http\Resources\WalletResource;
use App\Models\Transaction;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected readonly WalletService $walletService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // Ensure default NGN wallet exists
        if ($user->wallets()->count() === 0) {
            $this->walletService->createDefaultWallet($user, 'NGN');
        }

        $wallets = $user->wallets()->with('currency')->get();

        $recentTransactions = Transaction::where('user_id', $user->id)
            ->latest()
            ->limit(10)
            ->get();

        $monthlyInflow = Transaction::where('user_id', $user->id)
            ->where('status', 'completed')
            ->whereIn('type', ['deposit', 'crypto_sell', 'referral_reward', 'refund'])
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('net_amount');

        $monthlyOutflow = Transaction::where('user_id', $user->id)
            ->where('status', 'completed')
            ->whereIn('type', ['withdrawal', 'transfer', 'crypto_buy', 'airtime', 'data', 'bill', 'flight'])
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('amount');

        return $this->success([
            'wallets'             => WalletResource::collection($wallets),
            'recent_transactions' => TransactionResource::collection($recentTransactions),
            'summary'             => [
                'monthly_inflow'      => bcadd((string) $monthlyInflow, '0', 8),
                'monthly_outflow'     => bcadd((string) $monthlyOutflow, '0', 8),
                'total_transactions'  => Transaction::where('user_id', $user->id)->count(),
                'kyc_level'           => $user->kyc_level,
                'unread_notifications' => $user->unreadNotifications()->count(),
            ],
        ]);
    }
}
