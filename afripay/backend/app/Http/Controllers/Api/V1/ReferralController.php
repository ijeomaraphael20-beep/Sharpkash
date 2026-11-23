<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Referral;
use App\Services\ReferralService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReferralController extends Controller
{
    public function __construct(
        protected readonly ReferralService $referralService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user      = $request->user();
        $paginator = Referral::with('referee:id,first_name,last_name,email,created_at', 'rewards')
            ->where('referrer_id', $user->id)
            ->latest()
            ->paginate((int) $request->input('per_page', 15));

        return $this->paginated($paginator);
    }

    public function stats(Request $request): JsonResponse
    {
        return $this->success($this->referralService->getStats($request->user()));
    }

    public function link(Request $request): JsonResponse
    {
        $user = $request->user();
        return $this->success([
            'referral_code' => $user->referral_code,
            'referral_link' => rtrim(config('app.frontend_url'), '/') . '/register?ref=' . $user->referral_code,
        ]);
    }

    public function claim(Request $request): JsonResponse
    {
        $user      = $request->user();
        $qualified = Referral::where('referrer_id', $user->id)
            ->where('status', 'qualified')
            ->get();

        $claimedCount = 0;
        foreach ($qualified as $referral) {
            $this->referralService->creditReferralReward($referral);
            $claimedCount++;
        }

        return $this->success([
            'claimed' => $claimedCount,
            'stats'   => $this->referralService->getStats($user),
        ], $claimedCount > 0 ? "Claimed {$claimedCount} referral reward(s)." : 'No qualified referral rewards available to claim.');
    }
}
