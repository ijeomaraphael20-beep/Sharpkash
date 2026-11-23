<?php

namespace App\Exceptions;

use Throwable;

/**
 * Thrown when a payment gateway (Paystack, Flutterwave, Mock) returns an error,
 * rejects a request, or is unreachable.
 */
class PaymentProviderException extends IntegrationException
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        string $message,
        string $provider = 'payment',
        ?string $errorCode = null,
        int $httpStatus = 502,
        array $context = [],
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $provider, $errorCode, $httpStatus, $context, $previous);
    }
}
