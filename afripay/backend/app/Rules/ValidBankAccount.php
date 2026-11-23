<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * ValidBankAccount
 *
 * Validates African bank account numbers, with CBN NUBAN (10-digit) validation
 * for Nigeria (NG) and country-specific lengths for GH, KE, ZA, UG, TZ, RW.
 * When a 3-digit CBN bank code is supplied for NG, also verifies the NUBAN check digit.
 */
class ValidBankAccount implements ValidationRule
{
    /**
     * Allowed [min, max] numeric lengths per ISO-2 country code.
     */
    protected const COUNTRY_LENGTHS = [
        'NG' => [10, 10], // NUBAN standard
        'GH' => [10, 16],
        'KE' => [10, 16],
        'ZA' => [9, 13],
        'UG' => [10, 16],
        'TZ' => [10, 16],
        'RW' => [10, 16],
    ];

    /**
     * CBN NUBAN weighted check-digit multipliers.
     */
    protected const NUBAN_WEIGHTS = [3, 7, 3, 3, 7, 3, 3, 7, 3, 3, 7, 3];

    public function __construct(
        protected string $countryCode = 'NG',
        protected ?string $bankCode = null,
        protected bool $verifyNubanCheckDigit = false
    ) {
        $this->countryCode = strtoupper($countryCode);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) && !is_numeric($value)) {
            $fail("The {$attribute} must be a valid bank account number.");
            return;
        }

        $accountNumber = preg_replace('/[\s\-]/', '', trim((string) $value)) ?? '';

        if (!ctype_digit($accountNumber)) {
            $fail("The {$attribute} must contain digits only.");
            return;
        }

        [$min, $max] = self::COUNTRY_LENGTHS[$this->countryCode] ?? [8, 20];
        $len = strlen($accountNumber);

        if ($len < $min || $len > $max) {
            $msg = $min === $max
                ? "The {$attribute} must be exactly {$min} digits for {$this->countryCode}."
                : "The {$attribute} must be between {$min} and {$max} digits for {$this->countryCode}.";
            $fail($msg);
            return;
        }

        if ($this->countryCode === 'NG' && $this->verifyNubanCheckDigit && $this->bankCode !== null) {
            if (!$this->isValidNuban($this->bankCode, $accountNumber)) {
                $fail("The {$attribute} failed NUBAN check-digit verification.");
            }
        }
    }

    /**
     * Verify CBN 10-digit NUBAN check digit against a 3-digit bank code.
     */
    public function isValidNuban(string $bankCode, string $accountNumber): bool
    {
        $code = preg_replace('/\D/', '', $bankCode) ?? '';
        if (strlen($code) !== 3 || strlen($accountNumber) !== 10) {
            return false;
        }

        $cipher = $code . substr($accountNumber, 0, 9);
        $sum = 0;

        for ($i = 0; $i < 12; $i++) {
            $sum += ((int) $cipher[$i]) * self::NUBAN_WEIGHTS[$i];
        }

        $checkDigit = (10 - ($sum % 10)) % 10;

        return $checkDigit === (int) $accountNumber[9];
    }
}
