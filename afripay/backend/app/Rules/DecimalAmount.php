<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * DecimalAmount
 *
 * Ensures monetary amounts are strictly valid positive decimal strings/numbers:
 *   - Rejects scientific notation (e.g. 1e5), NaN, INF, negative or zero amounts
 *   - Enforces maximum decimal precision (default 2 for fiat, 8 for crypto)
 *   - Enforces configurable minimum and maximum bounds
 */
class DecimalAmount implements ValidationRule
{
    public function __construct(
        protected int $maxDecimals = 2,
        protected string|float $min = '0.01',
        protected string|float|null $max = '999999999999.99'
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            $fail("The {$attribute} must be a valid decimal monetary amount.");
            return;
        }

        if (is_float($value) && (is_nan($value) || is_infinite($value))) {
            $fail("The {$attribute} must be a finite decimal amount.");
            return;
        }

        $str = trim((string) $value);

        // Strict unsigned decimal pattern (no scientific notation, no commas, no negative signs)
        $pattern = $this->maxDecimals > 0
            ? '/^\d+(\.\d{1,' . $this->maxDecimals . '})?$/'
            : '/^\d+$/';

        if (!preg_match($pattern, $str)) {
            $fail("The {$attribute} must be a valid positive decimal with at most {$this->maxDecimals} decimal places.");
            return;
        }

        if ($this->compare($str, (string) $this->min) < 0) {
            $fail("The {$attribute} must be at least {$this->min}.");
            return;
        }

        if ($this->max !== null && $this->compare($str, (string) $this->max) > 0) {
            $fail("The {$attribute} may not exceed {$this->max}.");
        }
    }

    protected function compare(string $a, string $b): int
    {
        if (function_exists('bccomp')) {
            return bccomp($a, $b, max($this->maxDecimals, 8));
        }

        return (float) $a <=> (float) $b;
    }
}
