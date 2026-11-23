<?php

namespace App\Services;

use App\Models\Referral;
use App\Models\ReferralReward;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReferralService
{
    public function __construct(
        protected readonly WalletService $walletService,
        protected readonly TransactionService $transactionService,
        protected readonly LedgerService $ledgerService
    ) {}

    public function recordReferral(User $referrer, User $referee): Referral
    {
        return Referral::firstOrCreate(
            ['referee_id' => $referee->id],
            [
                'referrer_id' => $referrer->id,
                'status'      => 'pending',
            ]
        );
    }

    public function creditReferralReward(Referral $referral): void
    {
        if ($referral->status === 'paid') {
            return;
        }

        $rewardNgn = bcdiv((string) config('fintech.referral.reward_amount', 50000), '100', 8);

        DB::transaction(function () use ($referral, $rewardNgn) {
            $referrer = $referral->referrer;
            if (!$referrer) {
                return;
            }

            $wallet    = $this->walletService->getOrCreateWallet($referrer, 'NGN');
            $reference = 'REF-' . strtoupper(Str::random(12));

            $tx = $this->transactionService->create([
                'user_id'         => $referrer->id,
                'type'            => 'referral_reward',
                'status'          => 'completed',
                'amount'          => $rewardNgn,
                'fee'             => '0.00000000',
                'net_amount'      => $rewardNgn,
                'currency_code'   => 'NGN',
                'description'     => 'Referral reward bonus',
                'reference'       => $reference,
                'idempotency_key' => 'ref-reward-' . $referral->id,
                'to_wallet_id'    => $wallet->id,
            ]);

            $this->walletService->creditWallet(
                $wallet,
                $rewardNgn,
                $tx,
                'EXP-REF-NGN',
                'Referral Marketing Expense (NGN)',
                "Referral reward {$reference}"
            );

            $tx->completed_at = now();
            $tx->save();

            ReferralReward::create([
                'referral_id'    => $referral->id,
                'user_id'        => $referrer->id,
                'type'           => 'signup_bonus',
                'amount'         => $rewardNgn,
                'currency_code'  => 'NGN',
                'status'         => 'credited',
                'transaction_id' => $tx->id,
            ]);

            $referral->status = 'paid';
            $referral->save();
        });
    }

    public function getStats(User $user): array
    {
        $referrals = Referral::where('referrer_id', $user->id)->get();
        $earned    = ReferralReward::where('user_id', $user->id)
            ->where('status', 'credited')
            ->sum('amount');

        return [
            'referral_code'    => $user->referral_code,
            'referral_link'    => rtrim(config('app.frontend_url'), '/') . '/register?ref=' . $user->referral_code,
            'total_referrals'  => $referrals->count(),
            'successful'       => $referrals->whereIn('status', ['qualified', 'paid'])->count(),
            'pending'          => $referrals->where('status', 'pending')->count(),
            'total_earned'     => $this->ledgerService->normalizeAmount((string) $earned),
            'currency'         => 'NGN',
        ];
    }
}
