<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Base exception for all third-party integration errors.
 *
 * Carries provider name, upstream error code, HTTP status code, and sanitized context
 * so callers and global exception handlers can log and respond consistently.
 */
class IntegrationException extends RuntimeException
{
    protected string $provider;

    protected ?string $errorCode;

    protected int $httpStatus;

    /** @var array<string, mixed> */
    protected array $context;

    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        string $message,
        string $provider = 'unknown',
        ?string $errorCode = null,
        int $httpStatus = 502,
        array $context = [],
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $httpStatus, $previous);
        $this->provider = $provider;
        $this->errorCode = $errorCode;
        $this->httpStatus = $httpStatus;
        $this->context = $context;
    }

    public function getProvider(): string
    {
        return $this->provider;
    }

    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    /**
     * @return array<string, mixed>
     */
    public function getContext(): array
    {
        return $this->context;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'error' => true,
            'provider' => $this->provider,
            'error_code' => $this->errorCode,
            'message' => $this->getMessage(),
            'http_status' => $this->httpStatus,
        ];
    }
}
