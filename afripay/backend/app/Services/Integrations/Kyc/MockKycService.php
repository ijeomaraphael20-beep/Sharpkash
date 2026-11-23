<?php

namespace App\Services\Integrations\Kyc;

use App\Contracts\KycProviderInterface;
use App\Services\Integrations\Concerns\LogsIntegrationCalls;
use Illuminate\Support\Str;

/**
 * MockKycService
 *
 * Development & sandbox implementation of KycProviderInterface.
 * Deterministic verification rules:
 *   - BVNs starting with "1234" always pass
 *   - BVNs starting with "0000" always fail (for testing rejection flows)
 *   - Other valid 11-digit BVNs pass by default
 *   - NINs follow the identical "1234" (pass) / "0000" (fail) pattern
 *   - Documents always return "pending_review" for manual admin review testing
 *   - Liveness checks score based on payload validity
 *   - Every attempt is logged with sensitive identifiers masked
 *
 * Required Environment Variables:
 *   PLATFORM_SANDBOX_MODE=true  (or KYC_PROVIDER=mock)
 */
class MockKycService implements KycProviderInterface
{
    use LogsIntegrationCalls;

    /**
     * Verify a Nigerian 11-digit Bank Verification Number (BVN).
     *
     * @param  array{first_name?: string, last_name?: string, dob?: string, phone?: string} $userData
     * @return array{status: string, match: bool, name: ?string, dob: ?string, phone: ?string, verification_id: string, message: string, provider: string, sandbox: bool}
     */
    public function verifyBvn(string $bvn, array $userData): array
    {
        $cleanBvn = preg_replace('/\D+/', '', $bvn) ?? '';
        $verificationId = 'KYC_BVN_' . strtoupper(Str::random(10));

        if (strlen($cleanBvn) !== 11) {
            $result = [
                'status' => 'failed',
                'match' => false,
                'name' => null,
                'dob' => null,
                'phone' => null,
                'verification_id' => $verificationId,
                'message' => 'BVN must be exactly 11 digits.',
                'provider' => 'mock_kyc',
                'sandbox' => true,
            ];

            $this->logApiCall('mock_kyc', 'POST', '/mock/kyc/bvn', ['bvn' => $cleanBvn, 'user_data' => $userData], 422, $result, null, 'warning');

            return $result;
        }

        if (str_starts_with($cleanBvn, '0000')) {
            $result = [
                'status' => 'failed',
                'match' => false,
                'name' => null,
                'dob' => null,
                'phone' => null,
                'verification_id' => $verificationId,
                'message' => 'BVN verification failed: identity details do not match registry records.',
                'provider' => 'mock_kyc',
                'sandbox' => true,
            ];

            $this->logApiCall('mock_kyc', 'POST', '/mock/kyc/bvn', ['bvn' => $cleanBvn, 'user_data' => $userData], 200, $result, null, 'warning');

            return $result;
        }

        $passed = str_starts_with($cleanBvn, '1234') || ! str_starts_with($cleanBvn, '0000');
        $fullName = trim(((string) ($userData['first_name'] ?? 'Adebayo')) . ' ' . ((string) ($userData['last_name'] ?? 'Oluwaseun')));

        $result = [
            'status' => $passed ? 'verified' : 'failed',
            'match' => $passed,
            'name' => strtoupper($fullName),
            'dob' => (string) ($userData['dob'] ?? '1992-06-15'),
            'phone' => (string) ($userData['phone'] ?? '+2348012345678'),
            'verification_id' => $verificationId,
            'message' => $passed ? 'BVN verified successfully.' : 'BVN mismatch.',
            'provider' => 'mock_kyc',
            'sandbox' => true,
        ];

        $this->logApiCall('mock_kyc', 'POST', '/mock/kyc/bvn', ['bvn' => $cleanBvn, 'user_data' => $userData], 200, $result);

        return $result;
    }

    /**
     * Verify a Nigerian 11-digit National Identification Number (NIN).
     *
     * @param  array{first_name?: string, last_name?: string, dob?: string} $userData
     * @return array{status: string, match: bool, name: ?string, dob: ?string, verification_id: string, message: string, provider: string, sandbox: bool}
     */
    public function verifyNin(string $nin, array $userData): array
    {
        $cleanNin = preg_replace('/\D+/', '', $nin) ?? '';
        $verificationId = 'KYC_NIN_' . strtoupper(Str::random(10));

        if (strlen($cleanNin) !== 11) {
            $result = [
                'status' => 'failed',
                'match' => false,
                'name' => null,
                'dob' => null,
                'verification_id' => $verificationId,
                'message' => 'NIN must be exactly 11 digits.',
                'provider' => 'mock_kyc',
                'sandbox' => true,
            ];

            $this->logApiCall('mock_kyc', 'POST', '/mock/kyc/nin', ['nin' => $cleanNin, 'user_data' => $userData], 422, $result, null, 'warning');

            return $result;
        }

        if (str_starts_with($cleanNin, '0000')) {
            $result = [
                'status' => 'failed',
                'match' => false,
                'name' => null,
                'dob' => null,
                'verification_id' => $verificationId,
                'message' => 'NIN verification failed: record not found or mismatched.',
                'provider' => 'mock_kyc',
                'sandbox' => true,
            ];

            $this->logApiCall('mock_kyc', 'POST', '/mock/kyc/nin', ['nin' => $cleanNin, 'user_data' => $userData], 200, $result, null, 'warning');

            return $result;
        }

        $passed = str_starts_with($cleanNin, '1234') || ! str_starts_with($cleanNin, '0000');
        $fullName = trim(((string) ($userData['first_name'] ?? 'Adebayo')) . ' ' . ((string) ($userData['last_name'] ?? 'Oluwaseun')));

        $result = [
            'status' => $passed ? 'verified' : 'failed',
            'match' => $passed,
            'name' => strtoupper($fullName),
            'dob' => (string) ($userData['dob'] ?? '1992-06-15'),
            'verification_id' => $verificationId,
            'message' => $passed ? 'NIN verified successfully.' : 'NIN verification failed.',
            'provider' => 'mock_kyc',
            'sandbox' => true,
        ];

        $this->logApiCall('mock_kyc', 'POST', '/mock/kyc/nin', ['nin' => $cleanNin, 'user_data' => $userData], 200, $result);

        return $result;
    }

    /**
     * Submit an identity document — always returns "pending_review" in sandbox mode.
     *
     * @param  array{type: string, front_image: string, back_image?: ?string, country: string, user_id: string} $documentData
     * @return array{status: string, verification_id: string, document_type: string, country: string, message: string, provider: string, sandbox: bool}
     */
    public function verifyDocument(array $documentData): array
    {
        $verificationId = 'KYC_DOC_' . strtoupper(Str::random(10));

        $result = [
            'status' => 'pending review',
            'verification_id' => $verificationId,
            'document_type' => (string) ($documentData['type'] ?? 'national_id'),
            'country' => strtoupper((string) ($documentData['country'] ?? 'NG')),
            'message' => 'Document received and queued for manual compliance review.',
            'provider' => 'mock_kyc',
            'sandbox' => true,
        ];

        $this->logApiCall('mock_kyc', 'POST', '/mock/kyc/document', $documentData, 200, $result);

        return $result;
    }

    /**
     * Perform a simulated selfie liveness / anti-spoofing check.
     *
     * @return array{status: string, liveness_score: float, is_live: bool, verification_id: string, message: string, provider: string, sandbox: bool}
     */
    public function checkLiveness(string $selfieBase64): array
    {
        $verificationId = 'KYC_LIVE_' . strtoupper(Str::random(10));
        $trimmed = trim($selfieBase64);
        $isValid = strlen($trimmed) >= 16 && ! str_starts_with(strtolower($trimmed), 'fail');

        $result = [
            'status' => $isValid ? 'passed' : 'failed',
            'liveness_score' => $isValid ? 0.98 : 0.21,
            'is_live' => $isValid,
            'verification_id' => $verificationId,
            'message' => $isValid ? 'Liveness check passed.' : 'Unable to confirm liveness from submitted selfie.',
            'provider' => 'mock_kyc',
            'sandbox' => true,
        ];

        $this->logApiCall('mock_kyc', 'POST', '/mock/kyc/liveness', ['selfie' => $trimmed], 200, $result);

        return $result;
    }
}
