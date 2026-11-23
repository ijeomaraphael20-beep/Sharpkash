<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * ValidNigerianPhone
 *
 * Validates Nigerian mobile phone numbers across all major carriers:
 *   - MTN:     0703, 0704, 0706, 0803, 0806, 0810, 0813, 0814, 0816, 0903, 0906, 0913, 0916
 *   - Airtel:  0701, 0708, 0802, 0808, 0812, 0901, 0902, 0904, 0907, 0912
 *   - Glo:     0705, 0805, 0807, 0811, 0815, 0905, 0915
 *   - 9mobile: 0809, 0817, 0818, 0908, 0909
 *   - NTEL/Others: 0804, 0702
 *
 * Accepts local (08031234567), international (+2348031234567), or 2348031234567 formats.
 */
class ValidNigerianPhone implements ValidationRule
{
    /**
     * Valid Nigerian mobile prefixes (local 4-digit form starting with 0).
     */
    public const CARRIER_PREFIXES = [
        'mtn'     => ['0703', '0704', '0706', '0803', '0806', '0810', '0813', '0814', '0816', '0903', '0906', '0913', '0916'],
        'airtel'  => ['0701', '0708', '0802', '0808', '0812', '0901', '0902', '0904', '0907', '0911', '0912'],
        'glo'     => ['0705', '0805', '0807', '0811', '0815', '0905', '0915'],
        '9mobile' => ['0809', '0817', '0818', '0908', '0909'],
        'ntel'    => ['0804', '0702'],
    ];

    public function __construct(
        protected ?string $requiredCarrier = null
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) && !is_numeric($value)) {
            $fail("The {$attribute} must be a valid Nigerian phone number.");
            return;
        }

        $cleaned = preg_replace('/[\s\-\(\)\.]/', '', trim((string) $value)) ?? '';

        // Normalize to 11-digit local format (0XXXXXXXXXX)
        if (str_starts_with($cleaned, '+234')) {
            $local = '0' . substr($cleaned, 4);
        } elseif (str_starts_with($cleaned, '234') && strlen($cleaned) === 13) {
            $local = '0' . substr($cleaned, 3);
        } else {
            $local = $cleaned;
        }

        if (!preg_match('/^0\d{10}$/', $local)) {
            $fail("The {$attribute} must be a valid 11-digit Nigerian phone number (e.g. 08031234567 or +2348031234567).");
            return;
        }

        $prefix = substr($local, 0, 4);
        $detectedCarrier = self::detectCarrier($local);

        if ($detectedCarrier === null) {
            $fail("The {$attribute} does not match a recognized Nigerian mobile network prefix ({$prefix}).");
            return;
        }

        if ($this->requiredCarrier !== null && strtolower($this->requiredCarrier) !== $detectedCarrier) {
            $fail("The {$attribute} must belong to the {$this->requiredCarrier} network.");
        }
    }

    /**
     * Detect the Nigerian mobile carrier from a normalized 11-digit local number.
     */
    public static function detectCarrier(string $localNumber): ?string
    {
        $prefix = substr($localNumber, 0, 4);

        foreach (self::CARRIER_PREFIXES as $carrier => $prefixes) {
            if (in_array($prefix, $prefixes, true)) {
                return $carrier;
            }
        }

        return null;
    }
}
