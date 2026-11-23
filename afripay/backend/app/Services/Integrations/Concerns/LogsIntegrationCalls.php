<?php

namespace App\Services\Integrations\Concerns;

use Illuminate\Support\Facades\Log;

/**
 * Shared helper trait for structured, credential-sanitized integration logging.
 */
trait LogsIntegrationCalls
{
    /**
     * Keys whose values must be redacted before writing to logs.
     *
     * @var string[]
     */
    protected array $sensitiveLogKeys = [
        'authorization',
        'api_key',
        'apikey',
        'secret',
        'secret_key',
        'client_secret',
        'password',
        'pin',
        'token',
        'access_token',
        'refresh_token',
        'encryption_key',
        'webhook_secret',
        'verif-hash',
        'x-paystack-signature',
        'card_number',
        'cvv',
        'bvn',
        'nin',
        'selfie',
        'front_image',
        'back_image',
    ];

    /**
     * Log an outgoing third-party API request and response with sanitized payloads.
     *
     * @param array<string, mixed> $requestPayload
     * @param array<string, mixed> $responsePayload
     */
    protected function logApiCall(
        string $provider,
        string $method,
        string $endpoint,
        array $requestPayload = [],
        ?int $statusCode = null,
        array $responsePayload = [],
        ?float $durationMs = null,
        string $level = 'info'
    ): void {
        $context = [
            'provider' => $provider,
            'method' => strtoupper($method),
            'endpoint' => $endpoint,
            'status_code' => $statusCode,
            'duration_ms' => $durationMs !== null ? round($durationMs, 2) : null,
            'request' => $this->sanitizeForLog($requestPayload),
            'response' => $this->sanitizeForLog($responsePayload),
        ];

        $message = sprintf('[Integration:%s] %s %s', $provider, strtoupper($method), $endpoint);

        match ($level) {
            'error' => Log::error($message, $context),
            'warning' => Log::warning($message, $context),
            'debug' => Log::debug($message, $context),
            default => Log::info($message, $context),
        };
    }

    /**
     * Recursively redact sensitive keys and truncate large base64/binary blobs.
     *
     * @param  array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function sanitizeForLog(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string) $key);

            $isSensitive = false;
            foreach ($this->sensitiveLogKeys as $sensitiveKey) {
                if (str_contains($lowerKey, $sensitiveKey)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                if (is_string($value) && strlen($value) > 4) {
                    $sanitized[$key] = '***' . substr($value, -4);
                } else {
                    $sanitized[$key] = '***REDACTED***';
                }
                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeForLog($value);
            } elseif (is_string($value) && strlen($value) > 500) {
                $sanitized[$key] = substr($value, 0, 200) . '...[TRUNCATED:' . strlen($value) . 'bytes]';
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }
}
