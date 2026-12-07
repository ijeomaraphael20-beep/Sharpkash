<?php

namespace App\Services;

use App\Contracts\KycProviderInterface;
use App\Models\KycVerification;
use App\Models\User;
use App\Models\UserDocument;
use App\Notifications\KycNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class KycService
{
    public function __construct(
        protected readonly KycProviderInterface $kycProvider
    ) {}

    public function getStatus(User $user): array
    {
        $latest    = $user->kycVerifications()->latest()->first();
        $documents = $user->documents()->latest()->get();
        $levels    = config('fintech.kyc.levels', []);

        $derivedStatus = $user->kyc_level >= 1
            ? 'verified'
            : ($latest?->status ?? 'unverified');

        return [
            'level'               => (int) $user->kyc_level,
            'status'              => $derivedStatus,
            'current_level'       => (int) $user->kyc_level,
            'current_level_info'  => $levels[$user->kyc_level] ?? null,
            'latest_verification' => $latest,
            'documents'           => $documents->map(fn ($doc) => [
                'id'               => $doc->id,
                'document_type'    => $doc->document_type,
                'status'           => $doc->status,
                'rejection_reason' => $doc->rejection_reason,
                'created_at'       => $doc->created_at?->toIso8601String(),
            ]),
            'limits'              => $levels,
        ];
    }

    /**
     * Submit BVN / NIN / identity verification data.
     */
    public function submit(User $user, array $data): KycVerification
    {
        $targetLevel = (int) ($data['level'] ?? ($user->kyc_level + 1));
        $targetLevel = max(1, min(3, $targetLevel));

        $bvnVerified = false;
        $ninVerified = false;
        $providerResponses = [];

        $userMeta = [
            'first_name' => $user->first_name,
            'last_name'  => $user->last_name,
            'dob'        => $data['date_of_birth'] ?? $user->profile?->date_of_birth?->format('Y-m-d'),
            'phone'      => $user->phone,
        ];

        if (!empty($data['bvn'])) {
            $bvnRes = $this->kycProvider->verifyBvn($data['bvn'], $userMeta);
            $providerResponses['bvn'] = $bvnRes;
            $bvnVerified = (bool) ($bvnRes['match'] ?? false);

            $user->profile()->updateOrCreate(
                ['user_id' => $user->id],
                ['bvn' => $data['bvn']]
            );
        }

        if (!empty($data['nin'])) {
            $ninRes = $this->kycProvider->verifyNin($data['nin'], $userMeta);
            $providerResponses['nin'] = $ninRes;
            $ninVerified = (bool) ($ninRes['match'] ?? false);

            $user->profile()->updateOrCreate(
                ['user_id' => $user->id],
                ['nin' => $data['nin']]
            );
        }

        if (!empty($data['address'])) {
            $user->profile()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'address'       => $data['address'],
                    'city'          => $data['city'] ?? null,
                    'state'         => $data['state'] ?? null,
                    'date_of_birth' => $data['date_of_birth'] ?? null,
                ]
            );
        }

        // Auto-approve level 1 if BVN or NIN passed instant verification
        $autoApprove = $targetLevel === 1 && ($bvnVerified || $ninVerified);

        return DB::transaction(function () use ($user, $targetLevel, $bvnVerified, $ninVerified, $providerResponses, $autoApprove) {
            $verification = KycVerification::create([
                'user_id'            => $user->id,
                'level'              => $targetLevel,
                'status'             => $autoApprove ? 'approved' : 'pending',
                'bvn_verified'       => $bvnVerified,
                'nin_verified'       => $ninVerified,
                'document_verified'  => false,
                'address_verified'   => false,
                'selfie_verified'    => false,
                'liveness_verified'  => false,
                'provider_reference' => 'KYC-' . strtoupper(Str::random(12)),
                'provider_response'  => $providerResponses,
                'reviewed_at'        => $autoApprove ? now() : null,
            ]);

            if ($autoApprove && $user->kyc_level < $targetLevel) {
                $user->kyc_level = $targetLevel;
                $user->save();
                $user->notify(new KycNotification($verification, 'approved'));
            }

            return $verification;
        });
    }

    /**
     * Store uploaded KYC document securely on the private kyc disk.
     */
    public function uploadDocument(User $user, array $data, UploadedFile $frontImage, ?UploadedFile $backImage = null, ?UploadedFile $selfieImage = null): UserDocument
    {
        $folder    = "user_{$user->id}/" . now()->format('Y-m');
        $frontPath = $frontImage->store($folder, 'kyc');
        $backPath  = $backImage?->store($folder, 'kyc');
        $selfiePath = $selfieImage?->store($folder, 'kyc');

        $doc = UserDocument::create([
            'user_id'         => $user->id,
            'document_type'   => $data['document_type'],
            'document_number' => $data['document_number'] ?? null,
            'front_image'     => $frontPath,
            'back_image'      => $backPath,
            'selfie_image'    => $selfiePath,
            'status'          => 'pending',
        ]);

        // Notify KYC provider for async verification
        $this->kycProvider->verifyDocument([
            'type'        => $data['document_type'],
            'front_image' => $frontPath,
            'back_image'  => $backPath,
            'country'     => $data['country'] ?? 'NG',
            'user_id'     => (string) $user->id,
        ]);

        // Create a pending level 2 verification entry if none pending
        $pending = KycVerification::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'processing'])
            ->first();

        if (!$pending) {
            KycVerification::create([
                'user_id' => $user->id,
                'level'   => max(2, min(3, $user->kyc_level + 1)),
                'status'  => 'pending',
            ]);
        }

        return $doc;
    }

    public function approve(KycVerification $verification, User $reviewer, ?string $notes = null): KycVerification
    {
        return DB::transaction(function () use ($verification, $reviewer, $notes) {
            $verification->status            = 'approved';
            $verification->document_verified = true;
            $verification->reviewed_by       = $reviewer->id;
            $verification->reviewed_at       = now();
            $verification->notes             = $notes;
            $verification->save();

            UserDocument::where('user_id', $verification->user_id)
                ->where('status', 'pending')
                ->update([
                    'status'      => 'approved',
                    'reviewed_by' => $reviewer->id,
                    'reviewed_at' => now(),
                ]);

            $user = $verification->user;
            if ($user && $user->kyc_level < $verification->level) {
                $user->kyc_level = $verification->level;
                $user->save();
            }

            if ($user) {
                $user->notify(new KycNotification($verification, 'approved'));
            }

            return $verification->fresh(['user']);
        });
    }

    public function reject(KycVerification $verification, User $reviewer, string $reason): KycVerification
    {
        if (trim($reason) === '') {
            throw new RuntimeException('A rejection reason is required.');
        }

        return DB::transaction(function () use ($verification, $reviewer, $reason) {
            $verification->status      = 'rejected';
            $verification->notes       = $reason;
            $verification->reviewed_by = $reviewer->id;
            $verification->reviewed_at = now();
            $verification->save();

            UserDocument::where('user_id', $verification->user_id)
                ->where('status', 'pending')
                ->update([
                    'status'           => 'rejected',
                    'rejection_reason' => $reason,
                    'reviewed_by'      => $reviewer->id,
                    'reviewed_at'      => now(),
                ]);

            if ($verification->user) {
                $verification->user->notify(new KycNotification($verification, 'rejected', $reason));
            }

            return $verification->fresh(['user']);
        });
    }
}
