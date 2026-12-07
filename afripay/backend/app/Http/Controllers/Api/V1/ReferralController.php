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
        $stats     = $this->referralService->getStats($user);
        $referrals = Referral::with('referee:id,first_name,last_name,email,created_at', 'rewards')
            ->where('referrer_id', $user->id)
            ->latest()
            ->get()
            ->map(function (Referral $ref) {
                $rewardSum = (float) $ref->rewards->where('status', 'credited')->sum('amount');
                return [
                    'id'              => (string) $ref->id,
                    'referred_user'   => $ref->referee?->full_name ?? $ref->referee?->email ?? 'SharpKash User',
                    'email'           => $ref->referee?->email ?? '',
                    'status'          => $ref->status,
                    'reward_amount'   => $rewardSum,
                    'currency'        => 'NGN',
                    'created_at'      => $ref->created_at?->toIso8601String(),
                ];
            });

        return $this->success([
            'referral_code'        => $stats['referral_code'],
            'referral_link'        => $stats['referral_link'],
            'total_referrals'      => $stats['total_referrals'],
            'successful_referrals' => $stats['successful'],
            'pending_referrals'    => $stats['pending'],
            'total_earned'         => (float) $stats['total_earned'],
            'currency'             => $stats['currency'],
            'referrals'            => $referrals,
        ]);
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
