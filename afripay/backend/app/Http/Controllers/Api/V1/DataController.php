<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DataPurchase;
use App\Services\VtuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DataController extends Controller
{
    public function __construct(
        protected readonly VtuService $vtuService
    ) {}

    public function providers(): JsonResponse
    {
        return $this->success($this->vtuService->getProviders());
    }

    public function packages(Request $request): JsonResponse
    {
        $network = $request->input('network') ?? $request->input('provider_id');
        return $this->success($this->vtuService->getDataPackages($network ? (string) $network : null));
    }

    public function providerPackages(string $providerId): JsonResponse
    {
        return $this->success($this->vtuService->getDataPackages($providerId));
    }

    public function purchase(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'network'      => ['required_without:provider_id', 'nullable', 'string'],
            'provider_id'  => ['required_without:network', 'nullable'],
            'phone'        => ['required_without:phone_number', 'nullable', 'string', 'regex:/^(\+?234|0)[789][01]\d{8}$/'],
            'phone_number' => ['required_without:phone', 'nullable', 'string', 'regex:/^(\+?234|0)[789][01]\d{8}$/'],
            'package_id'   => ['required'],
        ]);

        $network        = (string) ($validated['network'] ?? $validated['provider_id']);
        $phone          = (string) ($validated['phone'] ?? $validated['phone_number']);
        $idempotencyKey = $request->header('X-Idempotency-Key', (string) Str::uuid());

        try {
            $purchase = $this->vtuService->purchaseData(
                $request->user(),
                $network,
                $phone,
                $validated['package_id'],
                $idempotencyKey
            );

            return $this->created([
                'id'                 => $purchase->id,
                'uuid'               => $purchase->uuid,
                'provider'           => $purchase->provider?->name,
                'package'            => $purchase->package?->name,
                'amount'             => (string) $purchase->amount,
                'status'             => $purchase->status,
                'reference'          => $purchase->transaction?->reference,
                'provider_reference' => $purchase->provider_reference,
                'created_at'         => $purchase->created_at?->toIso8601String(),
            ], 'Data bundle purchased successfully.');
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function history(Request $request): JsonResponse
    {
        $paginator = DataPurchase::with('provider', 'package', 'transaction')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate((int) $request->input('per_page', 15));

        $items = collect($paginator->items())->map(fn ($p) => [
            'id'         => $p->id,
            'uuid'       => $p->uuid,
            'provider'   => $p->provider?->name,
            'network'    => strtoupper((string) ($p->provider?->name ?? $p->provider?->slug ?? 'DATA')),
            'phone'      => $p->phone_number,
            'package'    => $p->package?->name,
            'amount'     => (string) $p->amount,
            'status'     => $p->status,
            'reference'  => $p->transaction?->reference,
            'created_at' => $p->created_at?->toIso8601String(),
        ]);

        return $this->paginated($paginator, $items);
    }
}
