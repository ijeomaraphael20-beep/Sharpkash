<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\AuditLog;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminTransactionController extends Controller
{
    public function __construct(
        protected readonly TransactionService $transactionService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Transaction::with('user')->latest();

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('currency')) {
            $query->where('currency_code', strtoupper($request->input('currency')));
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->input('user_id'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        $paginator = $query->paginate((int) $request->input('per_page', 20));

        return $this->paginated($paginator, TransactionResource::collection($paginator->items()));
    }

    public function show(string $reference): JsonResponse
    {
        $tx = Transaction::with('user', 'fees', 'ledgerEntries.ledgerAccount')
            ->where('reference', $reference)
            ->orWhere('uuid', $reference)
            ->firstOrFail();

        return $this->success(new TransactionResource($tx));
    }

    public function reverse(Request $request, string $reference): JsonResponse
    {
        $user = $request->user();
        if (!$user || !($user->hasRole('super_admin') || $user->hasRole('finance_admin') || ($user->is_admin && $user->roles()->count() === 0))) {
            return $this->error('Only super_admin or finance_admin may reverse financial transactions.', 403, null, 'FORBIDDEN');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $tx = Transaction::where('reference', $reference)
            ->orWhere('uuid', $reference)
            ->firstOrFail();

        $this->authorize('reverse', $tx);

        try {
            $reversal = $this->transactionService->reverse($tx, $validated['reason'], $request->user());

            AuditLog::create([
                'user_id'    => $tx->user_id,
                'admin_id'   => $request->user()->id,
                'action'     => 'admin.transaction.reversed',
                'model_type' => Transaction::class,
                'model_id'   => $tx->id,
                'old_values' => ['status' => 'completed'],
                'new_values' => ['status' => 'reversed', 'reversal_reference' => $reversal->reference, 'reason' => $validated['reason']],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return $this->success(new TransactionResource($reversal), 'Transaction reversed successfully.');
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function flag(Request $request, string $reference): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $tx = Transaction::where('reference', $reference)
            ->orWhere('uuid', $reference)
            ->firstOrFail();

        $tx->metadata = array_merge($tx->metadata ?? [], [
            'flagged'        => true,
            'flag_reason'    => $validated['reason'],
            'flagged_by'     => $request->user()->id,
            'flagged_at'     => now()->toIso8601String(),
        ]);
        $tx->save();

        AuditLog::create([
            'user_id'    => $tx->user_id,
            'admin_id'   => $request->user()->id,
            'action'     => 'admin.transaction.flagged',
            'model_type' => Transaction::class,
            'model_id'   => $tx->id,
            'new_values' => ['flag_reason' => $validated['reason']],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return $this->success(new TransactionResource($tx), 'Transaction flagged for compliance review.');
    }
}
