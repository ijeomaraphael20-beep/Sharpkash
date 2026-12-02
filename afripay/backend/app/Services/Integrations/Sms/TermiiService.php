<?php

namespace App\Services\Integrations\Sms;

use App\Contracts\SmsProviderInterface;
use App\Exceptions\IntegrationException;
use App\Services\Integrations\Concerns\LogsIntegrationCalls;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * TermiiService
 *
 * Concrete SmsProviderInterface implementation for Termii (Nigerian & Pan-African SMS/OTP API).
 * Supports transactional OTP delivery, single/bulk SMS notifications, and phone number lookup/verification.
 *
 * Required Environment Variables:
 *   SMS_PROVIDER=termii
 *   TERMII_API_KEY=...
 *   TERMII_SENDER_ID=SharpKash
 *   TERMII_BASE_URL=https://api.ng.termii.com/api
 *   TERMII_CHANNEL=dnd|generic|whatsapp
 *   TERMII_SANDBOX=true|false
 */
class TermiiService implements SmsProviderInterface
{
    use LogsIntegrationCalls;

    private string $baseUrl;

    private string $apiKey;

    private string $senderId;

    private string $channel;

    private bool $sandbox;

    private int $timeout;

    public function __construct()
    {
        $this->sandbox = (bool) config('integrations.sms.termii.sandbox', config('integrations.sandbox_mode', true));
        $this->baseUrl = rtrim((string) config('integrations.sms.termii.base_url', 'https://api.ng.termii.com/api'), '/');
        $this->apiKey = (string) config('integrations.sms.termii.api_key', config('fintech.sms.termii.api_key', ''));
        $this->senderId = (string) config('integrations.sms.termii.sender_id', config('fintech.sms.termii.sender_id', 'SharpKash'));
        $this->channel = (string) config('integrations.sms.termii.channel', 'dnd');
        $this->timeout = (int) config('integrations.timeout', 20);
    }

    /**
     * Send an OTP SMS via Termii `/sms/send` on the DND channel for guaranteed delivery.
     */
    public function sendOtp(string $phone, string $otp): bool
    {
        $message = sprintf(
            'Your SharpKash verification code is %s. Valid for 10 minutes. Never share this code with anyone.',
            $otp
        );

        return $this->dispatchSms($this->normalizePhone($phone), $message, 'dnd');
    }

    /**
     * Send a transactional/alert SMS notification.
     */
    public function sendNotification(string $phone, string $message): bool
    {
        return $this->dispatchSms($this->normalizePhone($phone), $message, $this->channel);
    }

    /**
     * Send bulk SMS notifications to up to 100 recipients in a single Termii API call.
     *
     * @param  string[] $phones
     * @return array{sent: bool, recipient_count: int, message_id: ?string}
     */
    public function sendBulkSms(array $phones, string $message): array
    {
        $normalizedPhones = array_values(array_map(fn (string $p): string => $this->normalizePhone($p), $phones));

        if ($this->sandbox && $this->apiKey === '') {
            $this->logApiCall('termii', 'POST', '/sms/send/bulk', ['count' => count($normalizedPhones)], 200, ['sandbox' => true]);

            return ['sent' => true, 'recipient_count' => count($normalizedPhones), 'message_id' => 'sbx_bulk_' . time()];
        }

        $payload = [
            'to' => $normalizedPhones,
            'from' => $this->senderId,
            'sms' => $message,
            'type' => 'plain',
            'channel' => $this->channel,
            'api_key' => $this->apiKey,
        ];

        $body = $this->post('/sms/send/bulk', $payload);

        return [
            'sent' => true,
            'recipient_count' => count($normalizedPhones),
            'message_id' => isset($body['message_id']) ? (string) $body['message_id'] : null,
        ];
    }

    /**
     * Verify / look up a phone number status and carrier via Termii Insights API.
     *
     * @return array{valid: bool, phone: string, country: ?string, network: ?string, status: string}
     */
    public function verifyPhoneNumber(string $phone): array
    {
        $normalized = $this->normalizePhone($phone);

        if ($this->sandbox && $this->apiKey === '') {
            return [
                'valid' => strlen($normalized) >= 10,
                'phone' => '+' . $normalized,
                'country' => str_starts_with($normalized, '234') ? 'Nigeria' : 'Unknown',
                'network' => 'Sandbox Carrier',
                'status' => 'active',
            ];
        }

        $startTime = microtime(true);

        try {
            $response = Http::acceptJson()
                ->timeout($this->timeout)
                ->get($this->baseUrl . '/check/dnd', [
                    'api_key' => $this->apiKey,
                    'phone_number' => $normalized,
                ]);
        } catch (ConnectionException $e) {
            throw new IntegrationException('Termii phone lookup failed: ' . $e->getMessage(), 'termii', 'CONNECTION_ERROR', 503, [], $e);
        }

        $durationMs = (microtime(true) - $startTime) * 1000;
        $body = $response->json() ?? [];
        $this->logApiCall('termii', 'GET', '/check/dnd', ['phone_number' => $normalized], $response->status(), $body, $durationMs, $response->successful() ? 'info' : 'warning');

        return [
            'valid' => $response->successful() && ! empty($body['number']),
            'phone' => '+' . $normalized,
            'country' => $body['network_code'] ?? null,
            'network' => $body['network'] ?? null,
            'status' => (string) ($body['status'] ?? 'unknown'),
        ];
    }

    protected function dispatchSms(string $phone, string $message, string $channel): bool
    {
        if ($this->sandbox && $this->apiKey === '') {
            $this->logApiCall('termii', 'POST', '/sms/send', ['to' => $phone, 'channel' => $channel], 200, ['sandbox' => true, 'delivered' => true]);

            return true;
        }

        $payload = [
            'to' => $phone,
            'from' => $this->senderId,
            'sms' => $message,
            'type' => 'plain',
            'channel' => $channel,
            'api_key' => $this->apiKey,
        ];

        $this->post('/sms/send', $payload);

        return true;
    }

    /**
     * @param  array<string, mixed> $payload
     * @return array<string, mixed>
     */
    protected function post(string $endpoint, array $payload): array
    {
        if ($this->apiKey === '') {
            throw new IntegrationException('Termii API key is not configured.', 'termii', 'MISSING_CREDENTIALS', 500);
        }

        $startTime = microtime(true);

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout($this->timeout)
                ->post($this->baseUrl . $endpoint, $payload);
        } catch (ConnectionException $e) {
            $durationMs = (microtime(true) - $startTime) * 1000;
            $this->logApiCall('termii', 'POST', $endpoint, $payload, 0, ['error' => $e->getMessage()], $durationMs, 'error');

            throw new IntegrationException('Unable to reach Termii API: ' . $e->getMessage(), 'termii', 'CONNECTION_ERROR', 503, [], $e);
        }

        $durationMs = (microtime(true) - $startTime) * 1000;
        $json = $response->json();
        $body = is_array($json) ? $json : ['raw_body' => $response->body()];

        $this->logApiCall('termii', 'POST', $endpoint, $payload, $response->status(), $body, $durationMs, $response->successful() ? 'info' : 'error');

        if (! $response->successful()) {
            throw new IntegrationException(
                (string) ($body['message'] ?? 'Termii SMS dispatch failed.'),
                'termii',
                'TERMII_ERROR',
                $response->status()
            );
        }

        return $body;
    }

    protected function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            return '234' . substr($digits, 1);
        }

        return $digits;
    }
}
