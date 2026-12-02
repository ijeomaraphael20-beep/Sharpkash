<?php

namespace App\Services\Integrations\Payment;

use App\Contracts\PaymentProviderInterface;
use App\Exceptions\InsufficientFundsException;
use App\Exceptions\PaymentProviderException;
use App\Services\Integrations\Concerns\LogsIntegrationCalls;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * PaystackService
 *
 * Concrete PaymentProviderInterface implementation for Paystack API.
 *
 * Required Environment Variables:
 *   PAYMENT_PROVIDER=paystack
 *   PAYSTACK_SECRET_KEY=sk_live_...          (Live secret key)
 *   PAYSTACK_TEST_SECRET_KEY=sk_test_...     (Sandbox/test secret key)
 *   PAYSTACK_PUBLIC_KEY=pk_live_...          (Public key)
 *   PAYSTACK_WEBHOOK_SECRET=...              (Webhook HMAC-SHA512 signing secret, defaults to secret key)
 *   PAYSTACK_BASE_URL=https://api.paystack.co
 *   PAYSTACK_SANDBOX=true|false
 */
class PaystackService implements PaymentProviderInterface
{
    use LogsIntegrationCalls;

    private string $baseUrl;

    private string $secretKey;

    private bool $sandbox;

    private int $timeout;

    public function __construct()
    {
        $this->sandbox = (bool) config('integrations.payment.paystack.sandbox', config('integrations.sandbox_mode', true));
        $this->baseUrl = rtrim((string) config('integrations.payment.paystack.base_url', 'https://api.paystack.co'), '/');
        $this->secretKey = $this->sandbox
            ? (string) config('integrations.payment.paystack.test_secret_key', config('fintech.paystack.secret_key', ''))
            : (string) config('integrations.payment.paystack.secret_key', config('fintech.paystack.secret_key', ''));
        $this->timeout = (int) config('integrations.timeout', 30);
    }

    /**
     * Initialize a Paystack deposit transaction.
     *
     * Note: Paystack expects amounts in the smallest currency unit (kobo for NGN, pesewas for GHS, cents for USD/ZAR).
     *
     * @param  array{email: string, amount: int, currency?: string, reference: string, callback_url?: string, metadata?: array, channels?: array} $data
     * @return array{reference: string, payment_link: string, access_code: string, authorization_url: string, provider: string, sandbox: bool}
     */
    public function initializeDeposit(array $data): array
    {
        $payload = [
            'email' => $data['email'],
            'amount' => (int) $data['amount'],
            'currency' => strtoupper((string) ($data['currency'] ?? 'NGN')),
            'reference' => $data['reference'],
        ];

        if (! empty($data['callback_url'])) {
            $payload['callback_url'] = $data['callback_url'];
        }

        if (! empty($data['metadata'])) {
            $payload['metadata'] = $data['metadata'];
        }

        if (! empty($data['channels'])) {
            $payload['channels'] = $data['channels'];
        }

        $body = $this->request('POST', '/transaction/initialize', $payload);
        $responseData = $body['data'] ?? [];

        return [
            'reference' => (string) ($responseData['reference'] ?? $data['reference']),
            'payment_link' => (string) ($responseData['authorization_url'] ?? ''),
            'authorization_url' => (string) ($responseData['authorization_url'] ?? ''),
            'access_code' => (string) ($responseData['access_code'] ?? ''),
            'provider' => 'paystack',
            'sandbox' => $this->sandbox,
        ];
    }

    /**
     * Verify a Paystack transaction by its reference.
     *
     * @return array{status: string, amount: int, currency: string, reference: string, paid_at: ?string, channel: ?string, fees: int, metadata: array, raw_status: string, provider: string}
     */
    public function verifyTransaction(string $reference): array
    {
        $body = $this->request('GET', '/transaction/verify/' . rawurlencode($reference));
        $tx = $body['data'] ?? [];
        $rawStatus = strtolower((string) ($tx['status'] ?? 'pending'));

        return [
            'status' => $this->normalizeTransactionStatus($rawStatus),
            'raw_status' => $rawStatus,
            'amount' => (int) ($tx['amount'] ?? 0),
            'currency' => strtoupper((string) ($tx['currency'] ?? 'NGN')),
            'reference' => (string) ($tx['reference'] ?? $reference),
            'paid_at' => $tx['paid_at'] ?? null,
            'channel' => $tx['channel'] ?? null,
            'fees' => (int) ($tx['fees'] ?? 0),
            'metadata' => is_array($tx['metadata'] ?? null) ? $tx['metadata'] : [],
            'customer_email' => $tx['customer']['email'] ?? null,
            'provider' => 'paystack',
        ];
    }

    /**
     * Initiate a bank transfer via Paystack.
     * Creates a transfer recipient automatically when `recipient_code` is not supplied.
     *
     * @param  array{account_number?: string, bank_code?: string, recipient_code?: string, recipient_name?: string, amount: int, currency?: string, narration?: string, reference: string} $data
     * @return array{reference: string, status: string, transfer_code: string, recipient_code: string, provider: string}
     */
    public function initiateTransfer(array $data): array
    {
        $currency = strtoupper((string) ($data['currency'] ?? 'NGN'));
        $recipientCode = $data['recipient_code'] ?? null;

        if (empty($recipientCode)) {
            $recipientCode = $this->createTransferRecipient([
                'name' => $data['recipient_name'] ?? 'SharpKash Beneficiary',
                'account_number' => $data['account_number'] ?? '',
                'bank_code' => $data['bank_code'] ?? '',
                'currency' => $currency,
            ]);
        }

        $payload = [
            'source' => 'balance',
            'amount' => (int) $data['amount'],
            'recipient' => $recipientCode,
            'reason' => (string) ($data['narration'] ?? 'SharpKash Transfer'),
            'reference' => $data['reference'],
            'currency' => $currency,
        ];

        $body = $this->request('POST', '/transfer', $payload);
        $transfer = $body['data'] ?? [];
        $rawStatus = strtolower((string) ($transfer['status'] ?? 'pending'));

        return [
            'reference' => (string) ($transfer['reference'] ?? $data['reference']),
            'status' => $this->normalizeTransferStatus($rawStatus),
            'raw_status' => $rawStatus,
            'transfer_code' => (string) ($transfer['transfer_code'] ?? ''),
            'recipient_code' => $recipientCode,
            'amount' => (int) ($transfer['amount'] ?? $data['amount']),
            'provider' => 'paystack',
        ];
    }

    /**
     * Verify a transfer status using its reference or Paystack transfer code.
     *
     * @return array{status: string, amount: int, reference: string, reason: ?string, transfer_code: ?string, provider: string}
     */
    public function verifyTransfer(string $reference): array
    {
        $endpoint = str_starts_with($reference, 'TRF_')
            ? '/transfer/' . rawurlencode($reference)
            : '/transfer/verify/' . rawurlencode($reference);

        $body = $this->request('GET', $endpoint);
        $transfer = $body['data'] ?? [];
        $rawStatus = strtolower((string) ($transfer['status'] ?? 'pending'));

        return [
            'status' => $this->normalizeTransferStatus($rawStatus),
            'raw_status' => $rawStatus,
            'amount' => (int) ($transfer['amount'] ?? 0),
            'reference' => (string) ($transfer['reference'] ?? $reference),
            'reason' => $transfer['reason'] ?? ($transfer['failures'] ?? null),
            'transfer_code' => $transfer['transfer_code'] ?? null,
            'provider' => 'paystack',
        ];
    }

    /**
     * List supported banks for the specified country.
     *
     * @return array<int, array{name: string, code: string, country: string, currency: string, active: bool}>
     */
    public function listBanks(string $country = 'NG'): array
    {
        $countryMap = [
            'NG' => 'nigeria',
            'GH' => 'ghana',
            'ZA' => 'south africa',
            'KE' => 'kenya',
        ];

        $upperCountry = strtoupper($country);
        $query = [
            'country' => $countryMap[$upperCountry] ?? strtolower($country),
            'perPage' => 100,
        ];

        $body = $this->request('GET', '/bank', $query);
        $banks = $body['data'] ?? [];

        return array_values(array_map(static function (array $bank) use ($upperCountry): array {
            return [
                'name' => (string) ($bank['name'] ?? ''),
                'code' => (string) ($bank['code'] ?? ''),
                'country' => $upperCountry,
                'currency' => (string) ($bank['currency'] ?? 'NGN'),
                'active' => (bool) ($bank['active'] ?? true),
            ];
        }, $banks));
    }

    /**
     * Resolve and verify a bank account number with Paystack.
     *
     * @return array{account_name: string, account_number: string, bank_code: string, bank_id: ?int, provider: string}
     */
    public function verifyBankAccount(string $accountNumber, string $bankCode): array
    {
        $body = $this->request('GET', '/bank/resolve', [
            'account_number' => $accountNumber,
            'bank_code' => $bankCode,
        ]);

        $account = $body['data'] ?? [];

        return [
            'account_name' => (string) ($account['account_name'] ?? ''),
            'account_number' => (string) ($account['account_number'] ?? $accountNumber),
            'bank_code' => $bankCode,
            'bank_id' => isset($account['bank_id']) ? (int) $account['bank_id'] : null,
            'provider' => 'paystack',
        ];
    }

    /**
     * Refund a previously completed Paystack transaction.
     *
     * @return array{status: string, refund_reference: string, amount: float, provider: string}
     */
    public function refund(string $reference, float $amount): array
    {
        $payload = [
            'transaction' => $reference,
            'amount' => (int) round($amount),
        ];

        $body = $this->request('POST', '/refund', $payload);
        $refund = $body['data'] ?? [];

        return [
            'status' => strtolower((string) ($refund['status'] ?? 'pending')),
            'refund_reference' => (string) ($refund['id'] ?? $refund['transaction_reference'] ?? ('RF_' . $reference)),
            'amount' => (float) ($refund['amount'] ?? $amount),
            'provider' => 'paystack',
        ];
    }

    /**
     * Create a Paystack transfer recipient before initiating a payout.
     *
     * @param array{name: string, account_number: string, bank_code: string, currency: string} $recipientData
     */
    protected function createTransferRecipient(array $recipientData): string
    {
        $type = match (strtoupper($recipientData['currency'])) {
            'GHS' => 'ghipss',
            'ZAR' => 'basa',
            default => 'nuban',
        };

        $payload = [
            'type' => $type,
            'name' => $recipientData['name'],
            'account_number' => $recipientData['account_number'],
            'bank_code' => $recipientData['bank_code'],
            'currency' => strtoupper($recipientData['currency']),
        ];

        $body = $this->request('POST', '/transferrecipient', $payload);
        $recipientCode = (string) ($body['data']['recipient_code'] ?? '');

        if ($recipientCode === '') {
            throw new PaymentProviderException(
                'Paystack failed to return a transfer recipient code.',
                'paystack',
                'RECIPIENT_CREATION_FAILED',
                502
            );
        }

        return $recipientCode;
    }

    /**
     * Execute an authenticated HTTP request against the Paystack API with logging and error handling.
     *
     * @param  array<string, mixed> $payload
     * @return array<string, mixed>
     */
    protected function request(string $method, string $endpoint, array $payload = []): array
    {
        if ($this->secretKey === '') {
            throw new PaymentProviderException(
                'Paystack secret key is not configured.',
                'paystack',
                'MISSING_CREDENTIALS',
                500
            );
        }

        $startTime = microtime(true);

        try {
            $client = $this->httpClient();
            $url = $this->baseUrl . $endpoint;

            /** @var Response $response */
            $response = strtoupper($method) === 'GET'
                ? $client->get($url, $payload)
                : $client->send(strtoupper($method), $url, ['json' => $payload]);
        } catch (ConnectionException $e) {
            $durationMs = (microtime(true) - $startTime) * 1000;
            $this->logApiCall('paystack', $method, $endpoint, $payload, 0, ['error' => $e->getMessage()], $durationMs, 'error');

            throw new PaymentProviderException(
                'Unable to connect to Paystack API: ' . $e->getMessage(),
                'paystack',
                'CONNECTION_ERROR',
                503,
                ['endpoint' => $endpoint],
                $e
            );
        }

        $durationMs = (microtime(true) - $startTime) * 1000;
        $statusCode = $response->status();
        $json = $response->json();
        $body = is_array($json) ? $json : ['raw_body' => $response->body()];

        $this->logApiCall(
            'paystack',
            $method,
            $endpoint,
            $payload,
            $statusCode,
            $body,
            $durationMs,
            $response->successful() ? 'info' : 'error'
        );

        $this->handleResponseErrors($statusCode, $body, $endpoint);

        return $body;
    }

    protected function httpClient(): PendingRequest
    {
        return Http::withToken($this->secretKey)
            ->acceptJson()
            ->asJson()
            ->timeout($this->timeout)
            ->retry(2, 250, static function ($exception): bool {
                return $exception instanceof ConnectionException;
            }, throw: false);
    }

    /**
     * Inspect Paystack status codes and logical status flags, throwing domain-specific exceptions.
     *
     * @param array<string, mixed> $body
     */
    protected function handleResponseErrors(int $statusCode, array $body, string $endpoint): void
    {
        $apiStatus = $body['status'] ?? null;
        $message = (string) ($body['message'] ?? 'Paystack request failed.');
        $errorCode = isset($body['code']) ? (string) $body['code'] : null;

        if ($statusCode >= 200 && $statusCode < 300 && $apiStatus !== false) {
            return;
        }

        $lowerMessage = strtolower($message);

        // Detect insufficient balance responses from Paystack (commonly 400 or 402)
        if (
            $statusCode === 402
            || str_contains($lowerMessage, 'balance is not enough')
            || str_contains($lowerMessage, 'insufficient')
            || $errorCode === 'transfer_insufficient_balance'
        ) {
            throw new InsufficientFundsException(
                $message,
                'paystack',
                $errorCode ?? 'INSUFFICIENT_FUNDS',
                ['endpoint' => $endpoint, 'http_status' => $statusCode]
            );
        }

        $mappedCode = match ($statusCode) {
            400 => $errorCode ?? 'BAD_REQUEST',
            401 => 'UNAUTHORIZED',
            403 => 'FORBIDDEN',
            404 => 'NOT_FOUND',
            422 => 'VALIDATION_ERROR',
            429 => 'RATE_LIMITED',
            default => $errorCode ?? ($statusCode >= 500 ? 'PROVIDER_SERVER_ERROR' : 'PROVIDER_ERROR'),
        };

        throw new PaymentProviderException(
            $message,
            'paystack',
            $mappedCode,
            $statusCode >= 400 ? $statusCode : 502,
            ['endpoint' => $endpoint, 'http_status' => $statusCode]
        );
    }

    protected function normalizeTransactionStatus(string $status): string
    {
        return match ($status) {
            'success' => 'success',
            'failed', 'reversed' => 'failed',
            'abandoned' => 'abandoned',
            default => 'pending',
        };
    }

    protected function normalizeTransferStatus(string $status): string
    {
        return match ($status) {
            'success' => 'success',
            'failed', 'reversed', 'abandoned' => 'failed',
            'otp', 'pending', 'queued', 'received' => 'pending',
            default => 'pending',
        };
    }
}
