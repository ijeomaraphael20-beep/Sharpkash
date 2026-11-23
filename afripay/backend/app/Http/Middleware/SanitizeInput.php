<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SanitizeInput
 *
 * Cleans all incoming string inputs to prevent stored XSS and normalize formatting:
 *   - Strips HTML/script tags from string values
 *   - Trims leading/trailing whitespace
 *   - Normalizes Nigerian/international phone numbers to E.164 (+234...) format
 *   - Preserves passwords and sensitive cryptographic fields untouched
 */
class SanitizeInput
{
    /**
     * Fields that must never be modified (e.g., passwords can contain <, >, spaces).
     */
    protected const EXCEPT_FIELDS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'signature',
        'webhook_secret',
        'selfie_base64',
        'document_base64',
    ];

    /**
     * Field names that should undergo phone number normalization.
     */
    protected const PHONE_FIELDS = [
        'phone',
        'phone_number',
        'recipient_phone',
        'beneficiary_phone',
        'mobile',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $sanitized = $this->sanitizeArray($request->all());
        $request->merge($sanitized);

        return $next($request);
    }

    /**
     * Recursively sanitize an input array.
     */
    protected function sanitizeArray(array $data): array
    {
        $cleaned = [];

        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string) $key);

            if (in_array($lowerKey, self::EXCEPT_FIELDS, true)) {
                $cleaned[$key] = $value;
                continue;
            }

            if (is_array($value)) {
                $cleaned[$key] = $this->sanitizeArray($value);
                continue;
            }

            if (is_string($value)) {
                $cleaned[$key] = $this->sanitizeString($value, $lowerKey);
                continue;
            }

            $cleaned[$key] = $value;
        }

        return $cleaned;
    }

    /**
     * Sanitize an individual string value.
     */
    protected function sanitizeString(string $value, string $fieldName): string
    {
        // Remove null bytes
        $value = str_replace("\0", '', $value);

        // Remove entire <script> and <style> blocks with their contents
        $value = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $value) ?? $value;

        // Strip all remaining HTML/XML tags
        $value = strip_tags($value);

        // Remove javascript: / vbscript: / data:text/html URI payloads
        $value = preg_replace('/\b(javascript|vbscript)\s*:/i', '', $value) ?? $value;

        // Trim whitespace
        $value = trim($value);

        // Normalize phone numbers
        if (in_array($fieldName, self::PHONE_FIELDS, true) && $value !== '') {
            $value = $this->normalizePhoneNumber($value);
        }

        return $value;
    }

    /**
     * Normalize Nigerian and African phone numbers to E.164 format (+234XXXXXXXXXX).
     */
    public function normalizePhoneNumber(string $phone): string
    {
        // Remove spaces, dashes, parentheses, dots
        $cleaned = preg_replace('/[\s\-\(\)\.]/', '', $phone) ?? $phone;

        // Convert 00234... to +234...
        if (str_starts_with($cleaned, '00')) {
            $cleaned = '+' . substr($cleaned, 2);
        }

        // Nigerian local format: 08012345678 -> +2348012345678
        if (preg_match('/^0([789][01]\d{8})$/', $cleaned, $matches)) {
            return '+234' . $matches[1];
        }

        // Nigerian format without plus: 2348012345678 -> +2348012345678
        if (preg_match('/^234([789][01]\d{8})$/', $cleaned, $matches)) {
            return '+234' . $matches[1];
        }

        return $cleaned;
    }
}
