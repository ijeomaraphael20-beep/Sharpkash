<?php

namespace App\Services\Security;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * EncryptionService
 *
 * Handles application-level encryption/decryption of sensitive PII and financial
 * fields (BVN, NIN, bank account numbers, phone numbers, TOTP secrets) using
 * Laravel's AES-256-CBC / APP_KEY encrypter, plus deterministic blind-indexing
 * (HMAC-SHA256) for exact-match database lookups on encrypted fields.
 */
class EncryptionService
{
    /**
     * Sensitive fields encrypted across SharpKash models.
     */
    public const SENSITIVE_FIELDS = [
        'bvn',
        'nin',
        'account_number',
        'phone',
        'phone_number',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Prefix marker used to detect already-encrypted values and avoid double-encryption.
     */
    protected const ENCRYPTED_PREFIX = 'enc::';

    /**
     * Encrypt a plaintext value using Laravel's APP_KEY encrypter.
     */
    public function encrypt(?string $plaintext): ?string
    {
        if ($plaintext === null || $plaintext === '') {
            return $plaintext;
        }

        if ($this->isEncrypted($plaintext)) {
            return $plaintext;
        }

        return self::ENCRYPTED_PREFIX . Crypt::encryptString($plaintext);
    }

    /**
     * Decrypt a previously encrypted value.
     *
     * @throws RuntimeException When decryption fails and $throwOnFailure is true.
     */
    public function decrypt(?string $ciphertext, bool $throwOnFailure = false): ?string
    {
        if ($ciphertext === null || $ciphertext === '') {
            return $ciphertext;
        }

        $raw = str_starts_with($ciphertext, self::ENCRYPTED_PREFIX)
            ? substr($ciphertext, strlen(self::ENCRYPTED_PREFIX))
            : $ciphertext;

        try {
            return Crypt::decryptString($raw);
        } catch (DecryptException $e) {
            Log::warning('EncryptionService failed to decrypt value', [
                'error' => $e->getMessage(),
            ]);

            if ($throwOnFailure) {
                throw new RuntimeException('Unable to decrypt sensitive field.', 0, $e);
            }

            // If value wasn't prefixed, it may be legacy plaintext
            if (!str_starts_with($ciphertext, self::ENCRYPTED_PREFIX)) {
                return $ciphertext;
            }

            return null;
        }
    }

    /**
     * Check whether a string already carries the encrypted prefix.
     */
    public function isEncrypted(?string $value): bool
    {
        return is_string($value) && str_starts_with($value, self::ENCRYPTED_PREFIX);
    }

    /**
     * Generate a deterministic HMAC-SHA256 blind index for exact-match lookups
     * without exposing plaintext PII in database indexes.
     */
    public function blindIndex(string $plaintext, string $context = 'default'): string
    {
        $key = (string) config('app.key');
        $normalized = strtolower(trim($plaintext));

        return hash_hmac('sha256', "{$context}:{$normalized}", $key);
    }

    /**
     * Encrypt an associative array of attributes based on a field whitelist.
     */
    public function encryptFields(array $attributes, array $fields = self::SENSITIVE_FIELDS): array
    {
        foreach ($fields as $field) {
            if (isset($attributes[$field]) && is_string($attributes[$field])) {
                $attributes[$field] = $this->encrypt($attributes[$field]);
            }
        }

        return $attributes;
    }

    /**
     * Decrypt an associative array of attributes based on a field whitelist.
     */
    public function decryptFields(array $attributes, array $fields = self::SENSITIVE_FIELDS): array
    {
        foreach ($fields as $field) {
            if (isset($attributes[$field]) && is_string($attributes[$field])) {
                $attributes[$field] = $this->decrypt($attributes[$field]);
            }
        }

        return $attributes;
    }

    /**
     * Mask a sensitive value for safe UI/log display (e.g., "12345678901" -> "*******8901").
     */
    public function mask(?string $value, int $visibleEnd = 4): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        $plain = $this->isEncrypted($value) ? ($this->decrypt($value) ?? '') : $value;
        $length = strlen($plain);

        if ($length <= $visibleEnd) {
            return str_repeat('*', $length);
        }

        return str_repeat('*', $length - $visibleEnd) . substr($plain, -$visibleEnd);
    }
}
