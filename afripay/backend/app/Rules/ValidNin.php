<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * ValidNin
 *
 * Validates a Nigerian National Identification Number (NIN):
 *   - Must be exactly 11 numeric digits
 *   - Rejects trivially invalid repeated-digit sequences in production
 */
class ValidNin implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) && !is_numeric($value)) {
            $fail("The {$attribute} must be a valid 11-digit NIN.");
            return;
        }

        $nin = trim((string) $value);

        if (!preg_match('/^\d{11}$/', $nin)) {
            $fail("The {$attribute} must be exactly 11 numeric digits.");
            return;
        }

        if (preg_match('/^(\d)\1{10}$/', $nin) && !(bool) config('fintech.sandbox_mode', false)) {
            $fail("The {$attribute} is not a valid NIN.");
        }
    }
}
