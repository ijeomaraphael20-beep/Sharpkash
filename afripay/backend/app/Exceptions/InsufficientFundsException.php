<?php

namespace App\Exceptions;

use Throwable;

/**
 * Thrown when a payment provider or wallet reports insufficient balance to complete
 * a transfer, payout, refund, or debit operation.
 */
class InsufficientFundsException extends PaymentProviderException
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        string $message = 'Insufficient funds available to complete this transaction.',
        string $provider = 'payment',
        ?string $errorCode = 'INSUFFICIENT_FUNDS',
        array $context = [],
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $provider, $errorCode, 422, $context, $previous);
    }
}
