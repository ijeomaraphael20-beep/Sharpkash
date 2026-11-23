<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Transaction::where('user_id', $request->user()->id)->latest();

        if ($request->filled('currency')) {
            $query->where('currency_code', strtoupper($request->input('currency')));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $paginator = $query->paginate((int) $request->input('per_page', 15));

        return $this->paginated($paginator, TransactionResource::collection($paginator->items()));
    }

    public function show(Request $request, string $reference): JsonResponse
    {
        $transaction = Transaction::where('reference', $reference)
            ->orWhere('uuid', $reference)
            ->firstOrFail();

        $this->authorize('view', $transaction);

        return $this->success(new TransactionResource($transaction->load('fees')));
    }

    public function summary(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $totalIn = Transaction::where('user_id', $userId)
            ->where('status', 'completed')
            ->whereIn('type', ['deposit', 'crypto_sell', 'refund', 'referral_reward'])
            ->sum('net_amount');

        $totalOut = Transaction::where('user_id', $userId)
            ->where('status', 'completed')
            ->whereIn('type', ['withdrawal', 'transfer', 'crypto_buy', 'airtime', 'data', 'bill', 'flight'])
            ->sum('amount');

        $byType = Transaction::where('user_id', $userId)
            ->where('status', 'completed')
            ->selectRaw('type, COUNT(*) as count, SUM(amount) as volume')
            ->groupBy('type')
            ->get();

        return $this->success([
            'total_inflow'  => bcadd((string) $totalIn, '0', 8),
            'total_outflow' => bcadd((string) $totalOut, '0', 8),
            'breakdown'     => $byType,
        ]);
    }
}
