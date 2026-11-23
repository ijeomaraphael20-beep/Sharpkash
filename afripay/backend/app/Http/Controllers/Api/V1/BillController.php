<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BillPaymentResource;
use App\Models\BillPayment;
use App\Services\BillService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BillController extends Controller
{
    public function __construct(
        protected readonly BillService $billService
    ) {}

    public function categories(): JsonResponse
    {
        return $this->success($this->billService->getCategories());
    }

    public function providers(Request $request): JsonResponse
    {
        $category = $request->input('category');
        return $this->success($this->billService->getProviders($category ? (string) $category : null));
    }

    public function categoryProviders(string $categoryId): JsonResponse
    {
        return $this->success($this->billService->getProviders($categoryId));
    }

    public function packages(Request $request): JsonResponse
    {
        $request->validate(['provider_id' => ['required']]);
        try {
            return $this->success($this->billService->getPackages($request->input('provider_id')));
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 404);
        }
    }

    public function validateAccount(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'provider_id'    => ['required_without_all:provider,service_id', 'nullable'],
            'provider'       => ['required_without_all:provider_id,service_id', 'nullable', 'string'],
            'service_id'     => ['required_without_all:provider_id,provider', 'nullable', 'string'],
            'account_number' => ['required_without_all:meter_number,customer_id', 'nullable', 'string', 'min:6', 'max:50'],
            'meter_number'   => ['required_without_all:account_number,customer_id', 'nullable', 'string', 'min:6', 'max:50'],
            'customer_id'    => ['required_without_all:account_number,meter_number', 'nullable', 'string', 'min:6', 'max:50'],
            'meter_type'     => ['sometimes', 'nullable', 'in:prepaid,postpaid'],
            'bill_type'      => ['sometimes', 'nullable', 'in:prepaid,postpaid'],
        ]);

        $providerId    = $validated['provider_id'] ?? $validated['provider'] ?? $validated['service_id'];
        $accountNumber = (string) ($validated['account_number'] ?? $validated['meter_number'] ?? $validated['customer_id']);
        $meterType     = $validated['meter_type'] ?? $validated['bill_type'] ?? null;

        try {
            $result = $this->billService->validateAccount(
                $providerId,
                $accountNumber,
                $meterType
            );
            return $this->success($result, 'Account validated successfully.');
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function pay(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'provider_id'    => ['required_without_all:provider,service_id', 'nullable'],
            'provider'       => ['required_without_all:provider_id,service_id', 'nullable', 'string'],
            'service_id'     => ['required_without_all:provider_id,provider', 'nullable', 'string'],
            'account_number' => ['required_without_all:meter_number,customer_id', 'nullable', 'string', 'min:6', 'max:50'],
            'meter_number'   => ['required_without_all:account_number,customer_id', 'nullable', 'string', 'min:6', 'max:50'],
            'customer_id'    => ['required_without_all:account_number,meter_number', 'nullable', 'string', 'min:6', 'max:50'],
            'amount'         => ['required', 'numeric', 'min:100', 'max:5000000'],
            'meter_type'     => ['sometimes', 'nullable', 'in:prepaid,postpaid'],
            'bill_type'      => ['sometimes', 'nullable', 'in:prepaid,postpaid'],
            'package_id'     => ['sometimes', 'nullable', 'string'],
        ]);

        $providerId     = $validated['provider_id'] ?? $validated['provider'] ?? $validated['service_id'];
        $accountNumber  = (string) ($validated['account_number'] ?? $validated['meter_number'] ?? $validated['customer_id']);
        $meterType      = $validated['meter_type'] ?? $validated['bill_type'] ?? null;
        $idempotencyKey = $request->header('X-Idempotency-Key', (string) Str::uuid());

        try {
            $payment = $this->billService->pay(
                $request->user(),
                $providerId,
                $accountNumber,
                (string) $validated['amount'],
                $idempotencyKey,
                $meterType,
                $validated['package_id'] ?? null
            );

            return $this->created(new BillPaymentResource($payment), 'Bill payment completed successfully.');
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function history(Request $request): JsonResponse
    {
        $query = BillPayment::with('provider.category', 'transaction')
            ->where('user_id', $request->user()->id)
            ->latest();

        if ($request->filled('category')) {
            $cat = strtolower((string) $request->input('category'));
            $query->whereHas('provider.category', fn ($q) => $q->where('slug', $cat));
        }

        $paginator = $query->paginate((int) $request->input('per_page', 15));

        return $this->paginated($paginator, BillPaymentResource::collection($paginator->items()));
    }
}
