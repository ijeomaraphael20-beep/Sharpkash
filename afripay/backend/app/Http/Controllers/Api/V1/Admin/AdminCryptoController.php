<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\CryptoOrderResource;
use App\Models\AuditLog;
use App\Models\CryptoOrder;
use App\Services\CryptoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminCryptoController extends Controller
{
    public function __construct(
        protected readonly CryptoService $cryptoService
    ) {}

    public function orders(Request $request): JsonResponse
    {
        $query = CryptoOrder::with('user', 'asset', 'transaction')->latest();

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $paginator = $query->paginate((int) $request->input('per_page', 20));

        return $this->paginated($paginator, CryptoOrderResource::collection($paginator->items()));
    }

    public function order(string $reference): JsonResponse
    {
        $order = CryptoOrder::with('user', 'asset', 'transaction')
            ->where('uuid', $reference)
            ->orWhereHas('transaction', fn ($q) => $q->where('reference', $reference))
            ->firstOrFail();

        return $this->success(new CryptoOrderResource($order));
    }

    public function settle(Request $request, string $reference): JsonResponse
    {
        $order = CryptoOrder::with('asset', 'transaction')
            ->where('uuid', $reference)
            ->orWhereHas('transaction', fn ($q) => $q->where('reference', $reference))
            ->firstOrFail();

        $settled = $this->cryptoService->settleOrder($order);

        AuditLog::create([
            'user_id'    => $order->user_id,
            'admin_id'   => $request->user()->id,
            'action'     => 'admin.crypto.settled',
            'model_type' => CryptoOrder::class,
            'model_id'   => $order->id,
            'new_values' => ['status' => 'completed'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return $this->success(new CryptoOrderResource($settled), 'Crypto order settled.');
    }
}
