<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * ValidCryptoAddress
 *
 * Validates cryptocurrency wallet addresses across supported networks:
 *   - BTC: Legacy (P2PKH 1...), P2SH (3...), SegWit Bech32 (bc1...)
 *   - ETH / ERC20 / BEP20 / MATIC: 0x + 40 hexadecimal characters
 *   - TRC20 / TRX: T + 33 Base58 characters
 *   - SOL: 32-44 Base58 characters
 *   - USDT: validates against specified network (TRC20, ERC20, BEP20, SOL) or any of them
 */
class ValidCryptoAddress implements ValidationRule
{
    public function __construct(
        protected ?string $assetOrNetwork = null
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) || trim($value) === '') {
            $fail("The {$attribute} must be a valid cryptocurrency address.");
            return;
        }

        $address = trim($value);
        $target  = strtoupper(trim((string) $this->assetOrNetwork));

        $valid = match ($target) {
            'BTC', 'BITCOIN'                              => $this->isValidBtc($address),
            'ETH', 'ETHEREUM', 'ERC20', 'BEP20', 'BSC', 'POLYGON', 'MATIC' => $this->isValidEvm($address),
            'TRX', 'TRON', 'TRC20'                        => $this->isValidTron($address),
            'SOL', 'SOLANA'                               => $this->isValidSolana($address),
            'USDT', 'USDC'                                => $this->isValidEvm($address) || $this->isValidTron($address) || $this->isValidSolana($address),
            ''                                            => $this->isValidBtc($address) || $this->isValidEvm($address) || $this->isValidTron($address),
            default                                       => $this->isValidBtc($address) || $this->isValidEvm($address) || $this->isValidTron($address),
        };

        if (!$valid) {
            $networkLabel = $target !== '' ? " for {$target}" : '';
            $fail("The {$attribute} is not a valid cryptocurrency address{$networkLabel}.");
        }
    }

    protected function isValidBtc(string $address): bool
    {
        // Legacy (1...), P2SH (3...), or Bech32 SegWit (bc1...)
        return (bool) preg_match('/^(bc1[a-z0-9]{25,62}|[13][a-km-zA-HJ-NP-Z1-9]{25,34})$/', $address);
    }

    protected function isValidEvm(string $address): bool
    {
        return (bool) preg_match('/^0x[a-fA-F0-9]{40}$/', $address);
    }

    protected function isValidTron(string $address): bool
    {
        return (bool) preg_match('/^T[a-km-zA-HJ-NP-Z1-9]{33}$/', $address);
    }

    protected function isValidSolana(string $address): bool
    {
        return (bool) preg_match('/^[1-9A-HJ-NP-Za-km-z]{32,44}$/', $address);
    }
}
