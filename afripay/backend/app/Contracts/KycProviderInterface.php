<?php

namespace App\Contracts;

/**
 * KycProviderInterface
 *
 * Contract for KYC/identity verification provider adapters.
 * Implementations: MockKycService (+ future: YouVerify, Smile Identity, etc.)
 *
 * Required ENV vars:
 *   KYC_PROVIDER=mock|youverify|smile
 *   YOUVERIFY_API_KEY, YOUVERIFY_BASE_URL (for YouVerify)
 *   SMILE_PARTNER_ID, SMILE_API_KEY (for Smile Identity)
 */
interface KycProviderInterface
{
    /**
     * Verify a Bank Verification Number (BVN) — Nigerian identity.
     *
     * @param  array{first_name?: string, last_name?: string, dob?: string, phone?: string} $userData
     * @return array{status: string, match: bool, name?: string, dob?: string, phone?: string, message?: string}
     */
    public function verifyBvn(string $bvn, array $userData): array;

    /**
     * Verify a National Identification Number (NIN).
     *
     * @param  array{first_name?: string, last_name?: string, dob?: string} $userData
     * @return array{status: string, match: bool, name?: string, dob?: string, message?: string}
     */
    public function verifyNin(string $nin, array $userData): array;

    /**
     * Submit a document for verification (passport, national ID, driver's licence).
     *
     * @param  array{
     *     type: string,
     *     front_image: string,
     *     back_image?: string,
     *     country: string,
     *     user_id: string
     * } $documentData
     * @return array{status: string, verification_id: string, message?: string}
     */
    public function verifyDocument(array $documentData): array;

    /**
     * Check liveness of a selfie (anti-spoofing).
     *
     * @param  string $selfieBase64 Base64-encoded JPEG/PNG selfie image
     * @return array{status: string, liveness_score: float, is_live: bool, message?: string}
     */
    public function checkLiveness(string $selfieBase64): array;
}
