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
 * FlutterwaveService
 *
 * Concrete PaymentProviderInterface implementation for Flutterwave v3 API.
 * Includes 3DES-ECB payload encryption for direct card charge transactions.
 *
 * Required Environment Variables:
 *   PAYMENT_PROVIDER=flutterwave
 *   FLUTTERWAVE_SECRET_KEY=FLWSECK-...
 *   FLUTTERWAVE_TEST_SECRET_KEY=FLWSECK_TEST-...
 *   FLUTTERWAVE_PUBLIC_KEY=FLWPUBK-...
 *   FLUTTERWAVE_ENCRYPTION_KEY=FLWSECK_TEST... (24-byte 3DES encryption key)
 *   FLUTTERWAVE_WEBHOOK_HASH=...               (Secret hash sent in `verif-hash` header)
 *   FLUTTERWAVE_BASE_URL=https://api.flutterwave.com/v3
 *   FLUTTERWAVE_SANDBOX=true|false
 */
class FlutterwaveService implements PaymentProviderInterface
{
    use LogsIntegrationCalls;

    private string $baseUrl;

    private string $secretKey;

    private string $encryptionKey;

    private bool $sandbox;

    private int $timeout;

    public function __construct()
    {
        $this->sandbox = (bool) config('integrations.payment.flutterwave.sandbox', config('integrations.sandbox_mode', true));
        $this->baseUrl = rtrim((string) config('integrations.payment.flutterwave.base_url', 'https://api.flutterwave.com/v3'), '/');
        $this->secretKey = $this->sandbox
            ? (string) config('integrations.payment.flutterwave.test_secret_key', config('fintech.flutterwave.secret_key', ''))
            : (string) config('integrations.payment.flutterwave.secret_key', config('fintech.flutterwave.secret_key', ''));
        $this->encryptionKey = (string) config('integrations.payment.flutterwave.encryption_key', '');
        $this->timeout = (int) config('integrations.timeout', 30);
    }

    /**
     * Initialize a Flutterwave Standard Checkout payment.
     *
     * Note: SharpKash internal amounts are passed in minor units (kobo/cents). Flutterwave v3
     * expects major units (e.g. NGN 1000.00), so we convert minor -> major automatically
     * unless `is_major_unit` is explicitly passed as true.
     *
     * @param  array{email: string, amount: int, currency?: string, reference: string, callback_url?: string, metadata?: array, name?: string, phone?: string, is_major_unit?: bool} $data
     * @return array{reference: string, payment_link: string, provider: string, sandbox: bool}
     */
    public function initializeDeposit(array $data): array
    {
        $isMajorUnit = (bool) ($data['is_major_unit'] ?? false);
        $amountMajor = $isMajorUnit ? (float) $data['amount'] : round(((float) $data['amount']) / 100, 2);

        $payload = [
            'tx_ref' => $data['reference'],
            'amount' => $amountMajor,
            'currency' => strtoupper((string) ($data['currency'] ?? 'NGN')),
            'redirect_url' => (string) ($data['callback_url'] ?? config('app.url') . '/payments/callback'),
            'customer' => [
                'email' => $data['email'],
                'name' => $data['name'] ?? 'SharpKash Customer',
                'phonenumber' => $data['phone'] ?? '',
            ],
            'customizations' => [
                'title' => config('fintech.name', 'SharpKash') . ' Wallet Funding',
                'description' => 'Fund your SharpKash wallet securely',
            ],
            'meta' => $data['metadata'] ?? [],
        ];

        $body = $this->request('POST', '/payments', $payload);
        $responseData = $body['data'] ?? [];

        return [
            'reference' => (string) $data['reference'],
            'payment_link' => (string) ($responseData['link'] ?? ''),
            'provider' => 'flutterwave',
            'sandbox' => $this->sandbox,
        ];
    }

    /**
     * Verify a Flutterwave transaction by tx_ref (or numeric Flutterwave transaction ID).
     *
     * @return array{status: string, amount: int, currency: string, reference: string, provider_id: ?string, paid_at: ?string, metadata: array, provider: string}
     */
    public function verifyTransaction(string $reference): array
    {
        if (ctype_digit($reference)) {
            $body = $this->request('GET', '/transactions/' . $reference . '/verify');
        } else {
            $body = $this->request('GET', '/transactions/verify_by_reference', ['tx_ref' => $reference]);
        }

        $tx = $body['data'] ?? [];
        $rawStatus = strtolower((string) ($tx['status'] ?? 'pending'));
        $amountMajor = (float) ($tx['amount'] ?? 0);

        return [
            'status' => $this->normalizeStatus($rawStatus),
            'raw_status' => $rawStatus,
            'amount' => (int) round($amountMajor * 100),
            'amount_major' => $amountMajor,
            'currency' => strtoupper((string) ($tx['currency'] ?? 'NGN')),
            'reference' => (string) ($tx['tx_ref'] ?? $reference),
            'provider_id' => isset($tx['id']) ? (string) $tx['id'] : null,
            'flw_ref' => $tx['flw_ref'] ?? null,
            'paid_at' => $tx['created_at'] ?? null,
            'channel' => $tx['payment_type'] ?? null,
            'fees' => (int) round(((float) ($tx['app_fee'] ?? 0)) * 100),
            'metadata' => is_array($tx['meta'] ?? null) ? $tx['meta'] : [],
            'provider' => 'flutterwave',
        ];
    }

    /**
     * Initiate a bank transfer (payout) via Flutterwave.
     *
     * @param  array{account_number: string, bank_code: string, amount: int, currency?: string, narration?: string, reference: string, recipient_name?: string, is_major_unit?: bool} $data
     * @return array{reference: string, status: string, transfer_id: ?string, provider: string}
     */
    public function initiateTransfer(array $data): array
    {
        $isMajorUnit = (bool) ($data['is_major_unit'] ?? false);
        $amountMajor = $isMajorUnit ? (float) $data['amount'] : round(((float) $data['amount']) / 100, 2);

        $payload = [
            'account_bank' => $data['bank_code'],
            'account_number' => $data['account_number'],
            'amount' => $amountMajor,
            'narration' => (string) ($data['narration'] ?? 'SharpKash Transfer'),
            'currency' => strtoupper((string) ($data['currency'] ?? 'NGN')),
            'reference' => $data['reference'],
            'debit_currency' => strtoupper((string) ($data['currency'] ?? 'NGN')),
        ];

        if (! empty($data['recipient_name'])) {
            $payload['beneficiary_name'] = $data['recipient_name'];
        }

        $body = $this->request('POST', '/transfers', $payload);
        $transfer = $body['data'] ?? [];
        $rawStatus = strtolower((string) ($transfer['status'] ?? 'new'));

        return [
            'reference' => (string) ($transfer['reference'] ?? $data['reference']),
            'status' => $this->normalizeTransferStatus($rawStatus),
            'raw_status' => $rawStatus,
            'transfer_id' => isset($transfer['id']) ? (string) $transfer['id'] : null,
            'amount' => (int) round(((float) ($transfer['amount'] ?? $amountMajor)) * 100),
            'provider' => 'flutterwave',
        ];
    }

    /**
     * Verify a Flutterwave transfer by ID or reference.
     *
     * @return array{status: string, amount: int, reference: string, reason: ?string, provider: string}
     */
    public function verifyTransfer(string $reference): array
    {
        if (ctype_digit($reference)) {
            $body = $this->request('GET', '/transfers/' . $reference);
            $transfer = $body['data'] ?? [];
        } else {
            $body = $this->request('GET', '/transfers', ['reference' => $reference]);
            $list = $body['data'] ?? [];
            $transfer = is_array($list) && isset($list[0]) ? $list[0] : (is_array($list) ? $list : []);
        }

        $rawStatus = strtolower((string) ($transfer['status'] ?? 'pending'));

        return [
            'status' => $this->normalizeTransferStatus($rawStatus),
            'raw_status' => $rawStatus,
            'amount' => (int) round(((float) ($transfer['amount'] ?? 0)) * 100),
            'reference' => (string) ($transfer['reference'] ?? $reference),
            'reason' => $transfer['complete_message'] ?? null,
            'provider' => 'flutterwave',
        ];
    }

    /**
     * List supported banks for a given African country ISO code (NG, GH, KE, ZA, UG, TZ, RW).
     *
     * @return array<int, array{name: string, code: string, country: string}>
     */
    public function listBanks(string $country = 'NG'): array
    {
        $upperCountry = strtoupper($country);
        $body = $this->request('GET', '/banks/' . rawurlencode($upperCountry));
        $banks = $body['data'] ?? [];

        return array_values(array_map(static function (array $bank) use ($upperCountry): array {
            return [
                'name' => (string) ($bank['name'] ?? ''),
                'code' => (string) ($bank['code'] ?? ''),
                'country' => $upperCountry,
            ];
        }, $banks));
    }

    /**
     * Resolve and verify a bank account number via Flutterwave.
     *
     * @return array{account_name: string, account_number: string, bank_code: string, provider: string}
     */
    public function verifyBankAccount(string $accountNumber, string $bankCode): array
    {
        $body = $this->request('POST', '/accounts/resolve', [
            'account_number' => $accountNumber,
            'account_bank' => $bankCode,
        ]);

        $account = $body['data'] ?? [];

        return [
            'account_name' => (string) ($account['account_name'] ?? ''),
            'account_number' => (string) ($account['account_number'] ?? $accountNumber),
            'bank_code' => $bankCode,
            'provider' => 'flutterwave',
        ];
    }

    /**
     * Refund a Flutterwave transaction.
     * Resolves Flutterwave's numeric transaction ID automatically if a `tx_ref` is passed.
     *
     * @return array{status: string, refund_reference: string, amount: float, provider: string}
     */
    public function refund(string $reference, float $amount): array
    {
        $transactionId = $reference;

        if (! ctype_digit($reference)) {
            $verified = $this->verifyTransaction($reference);
            $transactionId = (string) ($verified['provider_id'] ?? '');
            if ($transactionId === '') {
                throw new PaymentProviderException(
                    'Unable to resolve Flutterwave transaction ID for refund.',
                    'flutterwave',
                    'TRANSACTION_NOT_FOUND',
                    404
                );
            }
        }

        $amountMajor = round($amount / 100, 2);

        $body = $this->request('POST', '/transactions/' . $transactionId . '/refund', [
            'amount' => $amountMajor,
        ]);

        $refund = $body['data'] ?? [];

        return [
            'status' => strtolower((string) ($refund['status'] ?? 'completed')),
            'refund_reference' => (string) ($refund['id'] ?? ('FLW_RF_' . $reference)),
            'amount' => $amount,
            'provider' => 'flutterwave',
        ];
    }

    /**
     * Encrypt a card charge payload using Flutterwave's 3DES-ECB specification.
     *
     * @param array<string, mixed> $cardPayload
     */
    public function encryptCardPayload(array $cardPayload): string
    {
        if ($this->encryptionKey === '') {
            throw new PaymentProviderException(
                'Flutterwave encryption key is not configured for card transactions.',
                'flutterwave',
                'MISSING_ENCRYPTION_KEY',
                500
            );
        }

        $json = json_encode($cardPayload, JSON_THROW_ON_ERROR);
        $encrypted = openssl_encrypt($json, 'DES-EDE3', $this->encryptionKey, OPENSSL_RAW_DATA);

        if ($encrypted === false) {
            throw new PaymentProviderException(
                'Failed to encrypt Flutterwave card payload.',
                'flutterwave',
                'ENCRYPTION_FAILED',
                500
            );
        }

        return base64_encode($encrypted);
    }

    /**
     * Execute an encrypted direct card charge via Flutterwave (`POST /charges?type=card`).
     *
     * @param  array{card_number: string, cvv: string, expiry_month: string, expiry_year: string, currency: string, amount: float, email: string, tx_ref: string, fullname?: string, redirect_url?: string, authorization?: array} $cardData
     * @return array<string, mixed>
     */
    public function chargeCard(array $cardData): array
    {
        $encryptedClient = $this->encryptCardPayload($cardData);

        $body = $this->request('POST', '/charges?type=card', [
            'client' => $encryptedClient,
        ]);

        return [
            'status' => $this->normalizeStatus(strtolower((string) ($body['data']['status'] ?? 'pending'))),
            'reference' => (string) ($body['data']['tx_ref'] ?? $cardData['tx_ref']),
            'flw_ref' => $body['data']['flw_ref'] ?? null,
            'authorization' => $body['meta']['authorization'] ?? null,
            'provider' => 'flutterwave',
        ];
    }

    /**
     * Execute an authenticated HTTP request against the Flutterwave v3 API.
     *
     * @param  array<string, mixed> $payload
     * @return array<string, mixed>
     */
    protected function request(string $method, string $endpoint, array $payload = []): array
    {
        if ($this->secretKey === '') {
            throw new PaymentProviderException(
                'Flutterwave secret key is not configured.',
                'flutterwave',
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
            $this->logApiCall('flutterwave', $method, $endpoint, $payload, 0, ['error' => $e->getMessage()], $durationMs, 'error');

            throw new PaymentProviderException(
                'Unable to connect to Flutterwave API: ' . $e->getMessage(),
                'flutterwave',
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
            'flutterwave',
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
     * @param array<string, mixed> $body
     */
    protected function handleResponseErrors(int $statusCode, array $body, string $endpoint): void
    {
        $apiStatus = strtolower((string) ($body['status'] ?? ''));
        $message = (string) ($body['message'] ?? 'Flutterwave request failed.');

        if ($statusCode >= 200 && $statusCode < 300 && $apiStatus === 'success') {
            return;
        }

        $lowerMessage = strtolower($message);

        if (str_contains($lowerMessage, 'insufficient') || str_contains($lowerMessage, 'not enough balance')) {
            throw new InsufficientFundsException(
                $message,
                'flutterwave',
                'INSUFFICIENT_FUNDS',
                ['endpoint' => $endpoint, 'http_status' => $statusCode]
            );
        }

        throw new PaymentProviderException(
            $message,
            'flutterwave',
            $statusCode === 401 ? 'UNAUTHORIZED' : 'FLUTTERWAVE_ERROR',
            $statusCode >= 400 ? $statusCode : 502,
            ['endpoint' => $endpoint, 'http_status' => $statusCode]
        );
    }

    protected function normalizeStatus(string $status): string
    {
        return match ($status) {
            'successful', 'success', 'completed' => 'success',
            'failed', 'cancelled', 'error' => 'failed',
            default => 'pending',
        };
    }

    protected function normalizeTransferStatus(string $status): string
    {
        return match ($status) {
            'successful', 'success', 'completed' => 'success',
            'failed', 'reversed' => 'failed',
            'new', 'pending', 'processing' => 'pending',
            default => 'pending',
        };
    }
}
