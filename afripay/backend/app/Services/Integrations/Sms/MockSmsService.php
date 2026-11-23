<?php

namespace App\Services\Integrations\Sms;

use App\Contracts\SmsProviderInterface;
use App\Services\Integrations\Concerns\LogsIntegrationCalls;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * MockSmsService
 *
 * Development & sandbox implementation of SmsProviderInterface.
 * Logs every outbound SMS to Laravel's log file and stores OTPs in Redis/cache
 * for 10 minutes so integration tests and QA can verify OTP flows without live SMS charges.
 *
 * Required Environment Variables:
 *   PLATFORM_SANDBOX_MODE=true  (or SMS_PROVIDER=mock)
 */
class MockSmsService implements SmsProviderInterface
{
    use LogsIntegrationCalls;

    /**
     * Log OTP SMS and store OTP code in cache/Redis for verification.
     */
    public function sendOtp(string $phone, string $otp): bool
    {
        $normalized = $this->normalizePhone($phone);
        $cacheKey = "afripay:mock_sms:otp:{$normalized}";

        Cache::put($cacheKey, [
            'phone' => $normalized,
            'otp' => $otp,
            'sent_at' => now()->toIso8601String(),
        ], now()->addMinutes(10));

        Log::info('[MockSMS:OTP] Simulated OTP sent', [
            'phone' => $normalized,
            'otp_preview' => substr($otp, 0, 2) . str_repeat('*', max(0, strlen($otp) - 2)),
            'cache_key' => $cacheKey,
            'sandbox' => true,
        ]);

        return true;
    }

    /**
     * Log transactional SMS notification and return true.
     */
    public function sendNotification(string $phone, string $message): bool
    {
        $normalized = $this->normalizePhone($phone);

        Log::info('[MockSMS:Notification] Simulated SMS sent', [
            'phone' => $normalized,
            'message' => $message,
            'length' => strlen($message),
            'sandbox' => true,
        ]);

        return true;
    }

    /**
     * Verify a previously sent mock OTP from Redis/cache.
     */
    public function verifyStoredOtp(string $phone, string $otp): bool
    {
        $normalized = $this->normalizePhone($phone);
        $stored = Cache::get("afripay:mock_sms:otp:{$normalized}");

        return is_array($stored) && isset($stored['otp']) && hash_equals((string) $stored['otp'], $otp);
    }

    protected function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            return '+234' . substr($digits, 1);
        }

        return '+' . $digits;
    }
}
