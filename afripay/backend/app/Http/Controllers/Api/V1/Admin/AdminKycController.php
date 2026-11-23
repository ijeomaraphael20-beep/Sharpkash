<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\KycVerification;
use App\Services\KycService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminKycController extends Controller
{
    public function __construct(
        protected readonly KycService $kycService
    ) {}

    public function queue(Request $request): JsonResponse
    {
        $query = KycVerification::with(['user.profile', 'user.documents'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        } else {
            $query->whereIn('status', ['pending', 'processing']);
        }

        $paginator = $query->paginate((int) $request->input('per_page', 20));

        return $this->paginated($paginator);
    }

    public function show(int $kycId): JsonResponse
    {
        $kyc = KycVerification::with(['user.profile', 'user.documents', 'reviewer'])->findOrFail($kycId);
        return $this->success($kyc);
    }

    public function approve(Request $request, int $kycId): JsonResponse
    {
        $kyc = KycVerification::with('user')->where('id', $kycId)
            ->orWhere('user_id', $kycId)
            ->latest()
            ->firstOrFail();

        $approved = $this->kycService->approve($kyc, $request->user(), $request->input('notes'));

        AuditLog::create([
            'user_id'    => $approved->user_id,
            'admin_id'   => $request->user()->id,
            'action'     => 'admin.kyc.approved',
            'model_type' => KycVerification::class,
            'model_id'   => $approved->id,
            'new_values' => ['status' => 'approved', 'level' => $approved->level],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return $this->success($approved, 'KYC verification approved.');
    }

    public function reject(Request $request, int $kycId): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $kyc = KycVerification::with('user')->where('id', $kycId)
            ->orWhere('user_id', $kycId)
            ->latest()
            ->firstOrFail();

        $rejected = $this->kycService->reject($kyc, $request->user(), $validated['reason']);

        AuditLog::create([
            'user_id'    => $rejected->user_id,
            'admin_id'   => $request->user()->id,
            'action'     => 'admin.kyc.rejected',
            'model_type' => KycVerification::class,
            'model_id'   => $rejected->id,
            'new_values' => ['status' => 'rejected', 'reason' => $validated['reason']],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return $this->success($rejected, 'KYC verification rejected.');
    }
}
