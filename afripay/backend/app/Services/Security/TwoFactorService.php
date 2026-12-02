<?php

namespace App\Services\Security;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * TwoFactorService
 *
 * RFC 6238 TOTP (Time-based One-Time Password) implementation compatible with
 * Google Authenticator, Authy, and 1Password:
 *   - Generates Base32-encoded 160-bit TOTP secrets
 *   - Produces otpauth:// provisioning URIs for QR code rendering
 *   - Verifies 6-digit TOTP codes with configurable clock-drift window (+/- 1 step = 30s)
 *   - Prevents TOTP code replay within the same time window
 *   - Generates & validates 10 single-use backup recovery codes
 *   - Encrypts secrets and backup codes at rest via EncryptionService
 *   - Rate limits verification attempts (max 5 attempts per 5 minutes per user)
 */
class TwoFactorService
{
    protected const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    protected const DIGITS = 6;
    protected const PERIOD_SECONDS = 30;
    protected const BACKUP_CODE_COUNT = 10;
    protected const MAX_ATTEMPTS = 5;
    protected const DECAY_SECONDS = 300; // 5 minutes

    public function __construct(
        protected EncryptionService $encryption
    ) {
    }

    /**
     * Generate a cryptographically secure Base32 TOTP secret (32 chars = 160 bits).
     */
    public function generateSecret(int $length = 32): string
    {
        $secret = '';
        $maxIndex = strlen(self::BASE32_ALPHABET) - 1;

        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_ALPHABET[random_int(0, $maxIndex)];
        }

        return $secret;
    }

    /**
     * Generate an otpauth:// URI compatible with Google Authenticator QR scanners.
     */
    public function getProvisioningUri(string $accountName, string $secret, string $issuer = 'SharpKash'): string
    {
        $label = rawurlencode($issuer) . ':' . rawurlencode($accountName);

        return sprintf(
            'otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
            $label,
            $secret,
            rawurlencode($issuer),
            self::DIGITS,
            self::PERIOD_SECONDS
        );
    }

    /**
     * Enable 2FA for a user: generate secret + 10 backup codes and persist encrypted.
     *
     * @return array{secret: string, qr_uri: string, backup_codes: array<int, string>}
     */
    public function setupForUser(object $user): array
    {
        $secret = $this->generateSecret();
        $backupCodes = $this->generateBackupCodes();

        $user->two_factor_secret = $this->encryption->encrypt($secret);
        $user->two_factor_recovery_codes = $this->encryption->encrypt(json_encode($backupCodes));
        $user->save();

        return [
            'secret'       => $secret,
            'qr_uri'       => $this->getProvisioningUri((string) $user->email, $secret),
            'backup_codes' => $backupCodes,
        ];
    }

    /**
     * Confirm and activate 2FA once the user proves possession via a valid TOTP code.
     */
    public function confirmForUser(object $user, string $code): bool
    {
        if (!$this->verifyForUser($user, $code)) {
            return false;
        }

        if (isset($user->two_factor_enabled) || property_exists($user, 'two_factor_enabled') || array_key_exists('two_factor_enabled', $user->getAttributes())) {
            $user->two_factor_enabled = true;
        }
        if (array_key_exists('two_factor_confirmed_at', $user->getAttributes())) {
            $user->two_factor_confirmed_at = now();
        }
        $user->save();

        return true;
    }

    /**
     * Disable 2FA for a user and clear encrypted secret and recovery codes.
     */
    public function disableForUser(object $user): void
    {
        $user->two_factor_secret = null;
        $user->two_factor_recovery_codes = null;
        if (array_key_exists('two_factor_enabled', $user->getAttributes())) {
            $user->two_factor_enabled = false;
        }
        if (array_key_exists('two_factor_confirmed_at', $user->getAttributes())) {
            $user->two_factor_confirmed_at = null;
        }
        $user->save();
    }

    /**
     * Verify a TOTP code or single-use backup code for a user with rate limiting.
     *
     * @throws RuntimeException If verification rate limit is exceeded.
     */
    public function verifyForUser(object $user, string $code): bool
    {
        $rateKey = '2fa:verify:' . $user->id;

        if (RateLimiter::tooManyAttempts($rateKey, self::MAX_ATTEMPTS)) {
            $retryAfter = RateLimiter::availableIn($rateKey);
            Log::warning('2FA verification rate limit exceeded', [
                'user_id'     => $user->id,
                'retry_after' => $retryAfter,
            ]);
            throw new RuntimeException("Too many 2FA verification attempts. Try again in {$retryAfter} seconds.");
        }

        $cleanCode = preg_replace('/\s+/', '', trim($code)) ?? '';

        // 1. Try standard 6-digit TOTP verification
        $encryptedSecret = $user->two_factor_secret ?? null;
        if (!empty($encryptedSecret)) {
            $secret = $this->encryption->decrypt($encryptedSecret);
            if ($secret && $this->verifyCode($secret, $cleanCode, (string) $user->id)) {
                RateLimiter::clear($rateKey);
                return true;
            }
        }

        // 2. Fall back to single-use backup code verification
        if ($this->verifyBackupCode($user, $cleanCode)) {
            RateLimiter::clear($rateKey);
            return true;
        }

        RateLimiter::hit($rateKey, self::DECAY_SECONDS);

        Log::warning('2FA verification failed', [
            'user_id'  => $user->id,
            'attempts' => RateLimiter::attempts($rateKey),
        ]);

        return false;
    }

    /**
     * Verify a raw 6-digit TOTP code against a Base32 secret.
     */
    public function verifyCode(string $secret, string $code, ?string $replayScope = null, int $window = 1, ?int $timestamp = null): bool
    {
        if (!preg_match('/^\d{' . self::DIGITS . '}$/', $code)) {
            return false;
        }

        $timeSlice = (int) floor(($timestamp ?? time()) / self::PERIOD_SECONDS);

        for ($offset = -$window; $offset <= $window; $offset++) {
            $candidateSlice = $timeSlice + $offset;
            $expected = $this->generateTotpAtSlice($secret, $candidateSlice);

            if (hash_equals($expected, $code)) {
                // Prevent replay of the same TOTP token in the same slice
                if ($replayScope !== null) {
                    $replayKey = "2fa:used:{$replayScope}:{$candidateSlice}:{$code}";
                    if (!Cache::add($replayKey, true, self::PERIOD_SECONDS * ($window + 2))) {
                        return false;
                    }
                }

                return true;
            }
        }

        return false;
    }

    /**
     * Compute the current 6-digit TOTP code for a secret (useful for tests & verification).
     */
    public function getCurrentCode(string $secret, ?int $timestamp = null): string
    {
        $timeSlice = (int) floor(($timestamp ?? time()) / self::PERIOD_SECONDS);

        return $this->generateTotpAtSlice($secret, $timeSlice);
    }

    /**
     * Generate 10 single-use backup recovery codes (format: XXXX-XXXX).
     *
     * @return array<int, string>
     */
    public function generateBackupCodes(int $count = self::BACKUP_CODE_COUNT): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $part1 = strtoupper(Str::random(4));
            $part2 = strtoupper(Str::random(4));
            $codes[] = "{$part1}-{$part2}";
        }

        return $codes;
    }

    /**
     * Validate and consume a single-use backup recovery code.
     */
    public function verifyBackupCode(object $user, string $code): bool
    {
        $encryptedCodes = $user->two_factor_recovery_codes ?? null;
        if (empty($encryptedCodes)) {
            return false;
        }

        $decrypted = $this->encryption->decrypt($encryptedCodes);
        $codes = json_decode((string) $decrypted, true);

        if (!is_array($codes)) {
            return false;
        }

        $normalized = strtoupper(trim($code));
        foreach ($codes as $index => $storedCode) {
            if (is_string($storedCode) && hash_equals(strtoupper($storedCode), $normalized)) {
                unset($codes[$index]);
                $user->two_factor_recovery_codes = $this->encryption->encrypt(json_encode(array_values($codes)));
                $user->save();

                Log::info('2FA backup code consumed', [
                    'user_id'         => $user->id,
                    'remaining_codes' => count($codes),
                ]);

                return true;
            }
        }

        return false;
    }

    /**
     * RFC 6238 / RFC 4226 HOTP/TOTP generator for a specific 30-second time slice.
     */
    protected function generateTotpAtSlice(string $secret, int $timeSlice): string
    {
        $binaryKey = $this->base32Decode($secret);
        $timeBytes = pack('N*', 0, $timeSlice);
        $hmac = hash_hmac('sha1', $timeBytes, $binaryKey, true);
        $offset = ord($hmac[19]) & 0x0F;

        $binary = (
            ((ord($hmac[$offset]) & 0x7F) << 24) |
            ((ord($hmac[$offset + 1]) & 0xFF) << 16) |
            ((ord($hmac[$offset + 2]) & 0xFF) << 8) |
            (ord($hmac[$offset + 3]) & 0xFF)
        );

        $otp = $binary % (10 ** self::DIGITS);

        return str_pad((string) $otp, self::DIGITS, '0', STR_PAD_LEFT);
    }

    /**
     * Decode a Base32 string into raw binary bytes.
     */
    protected function base32Decode(string $secret): string
    {
        $secret = strtoupper(rtrim($secret, '='));
        $buffer = 0;
        $bitsLeft = 0;
        $output = '';

        for ($i = 0, $len = strlen($secret); $i < $len; $i++) {
            $val = strpos(self::BASE32_ALPHABET, $secret[$i]);
            if ($val === false) {
                continue;
            }

            $buffer = ($buffer << 5) | $val;
            $bitsLeft += 5;

            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $output;
    }
}
