<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * ValidBvn
 *
 * Validates a Nigerian Bank Verification Number (BVN):
 *   - Must be exactly 11 numeric digits
 *   - Rejects trivially invalid repeated-digit sequences (e.g. 11111111111)
 */
class ValidBvn implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) && !is_numeric($value)) {
            $fail("The {$attribute} must be a valid 11-digit BVN.");
            return;
        }

        $bvn = trim((string) $value);

        if (!preg_match('/^\d{11}$/', $bvn)) {
            $fail("The {$attribute} must be exactly 11 numeric digits.");
            return;
        }

        // Reject all-identical digit patterns (except 0000... in sandbox testing if configured)
        if (preg_match('/^(\d)\1{10}$/', $bvn) && !(bool) config('fintech.sandbox_mode', false)) {
            $fail("The {$attribute} is not a valid BVN.");
        }
    }
}
