<?php

namespace App\Services\Integrations\Vtu;

use App\Contracts\VtuProviderInterface;
use App\Exceptions\IntegrationException;
use App\Services\Integrations\Concerns\LogsIntegrationCalls;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * ReloadlyService
 *
 * Concrete VtuProviderInterface implementation for Reloadly Airtime & Data API.
 * Uses OAuth2 client_credentials authentication with Redis token caching and
 * supports pan-African & international mobile top-ups.
 *
 * Required Environment Variables:
 *   VTU_PROVIDER=reloadly
 *   RELOADLY_CLIENT_ID=...
 *   RELOADLY_CLIENT_SECRET=...
 *   RELOADLY_ENV=sandbox|production
 *   RELOADLY_AUTH_URL=https://auth.reloadly.com/oauth/token
 *   RELOADLY_BASE_URL=https://topups.reloadly.com
 *   RELOADLY_SANDBOX_BASE_URL=https://topups-sandbox.reloadly.com
 */
class ReloadlyService implements VtuProviderInterface
{
    use LogsIntegrationCalls;

    private string $authUrl;

    private string $baseUrl;

    private string $clientId;

    private string $clientSecret;

    private bool $sandbox;

    private int $timeout;

    public function __construct()
    {
        $this->sandbox = (bool) config('integrations.vtu.reloadly.sandbox', config('integrations.sandbox_mode', true));
        $this->authUrl = (string) config('integrations.vtu.reloadly.auth_url', 'https://auth.reloadly.com/oauth/token');
        $this->baseUrl = rtrim(
            (string) ($this->sandbox
                ? config('integrations.vtu.reloadly.sandbox_base_url', 'https://topups-sandbox.reloadly.com')
                : config('integrations.vtu.reloadly.base_url', 'https://topups.reloadly.com')),
            '/'
        );
        $this->clientId = (string) config('integrations.vtu.reloadly.client_id', '');
        $this->clientSecret = (string) config('integrations.vtu.reloadly.client_secret', '');
        $this->timeout = (int) config('integrations.timeout', 30);
    }

    /**
     * Fetch supported operators across SharpKash's primary African markets (NG, GH, KE, ZA, UG, TZ, RW).
     *
     * @return array<int, array{code: string, name: string, country: string, logo: ?string, data_supported: bool}>
     */
    public function getProviders(string $countryIso = 'NG'): array
    {
        $iso = strtoupper($countryIso);

        return Cache::remember("afripay:reloadly:operators:{$iso}", now()->addHours(6), function () use ($iso): array {
            $body = $this->request('GET', "/operators/countries/{$iso}", [
                'includeBundles' => 'true',
                'includeData' => 'true',
            ]);

            if (! is_array($body)) {
                return [];
            }

            return array_values(array_map(static function (array $operator) use ($iso): array {
                return [
                    'code' => (string) ($operator['operatorId'] ?? $operator['id'] ?? ''),
                    'name' => (string) ($operator['name'] ?? ''),
                    'country' => (string) ($operator['country']['isoName'] ?? $iso),
                    'logo' => $operator['logoUrls'][0] ?? null,
                    'data_supported' => (bool) ($operator['data'] ?? false),
                ];
            }, $body));
        });
    }

    /**
     * Purchase international/African airtime via Reloadly POST /topups.
     *
     * @param  array{phone: string, provider_code: string, amount: float, reference: string, country_code?: string, use_local_amount?: bool} $data
     * @return array{status: string, reference: string, provider_reference: string, phone: string, amount: float, provider: string}
     */
    public function purchaseAirtime(array $data): array
    {
        $reference = (string) ($data['reference'] ?? ('RLD_AIR_' . strtoupper(Str::random(10))));
        $countryCode = strtoupper((string) ($data['country_code'] ?? 'NG'));
        $phone = ltrim(preg_replace('/\s+/', '', (string) $data['phone']) ?? '', '+');

        $payload = [
            'operatorId' => (int) $data['provider_code'],
            'amount' => (float) $data['amount'],
            'useLocalAmount' => (bool) ($data['use_local_amount'] ?? true),
            'customIdentifier' => $reference,
            'recipientPhone' => [
                'countryCode' => $countryCode,
                'number' => $phone,
            ],
        ];

        $body = $this->request('POST', '/topups', $payload);
        $providerRef = (string) ($body['transactionId'] ?? ('RLD_' . strtoupper(Str::random(8))));
        $rawStatus = strtolower((string) ($body['status'] ?? 'successful'));

        return [
            'status' => $this->normalizeStatus($rawStatus),
            'reference' => $reference,
            'provider_reference' => $providerRef,
            'phone' => '+' . $phone,
            'amount' => (float) ($body['deliveredAmount'] ?? $data['amount']),
            'currency' => (string) ($body['deliveredAmountCurrencyCode'] ?? 'NGN'),
            'provider' => 'reloadly',
        ];
    }

    /**
     * Retrieve data bundle packages for a Reloadly operator ID.
     *
     * @return array<int, array{id: string, name: string, size: string, price: float, validity: string}>
     */
    public function getDataPackages(string $providerCode): array
    {
        return Cache::remember("afripay:reloadly:data:{$providerCode}", now()->addHours(2), function () use ($providerCode): array {
            $body = $this->request('GET', '/operators/' . rawurlencode($providerCode));
            $fixedDescriptions = $body['localFixedAmountsDescriptions'] ?? $body['fixedAmountsDescriptions'] ?? [];

            $packages = [];
            foreach ($fixedDescriptions as $amountKey => $description) {
                $descString = (string) $description;
                $packages[] = [
                    'id' => (string) $amountKey,
                    'name' => $descString,
                    'size' => $descString,
                    'price' => (float) $amountKey,
                    'validity' => 'As specified by operator',
                ];
            }

            return $packages;
        });
    }

    /**
     * Purchase a Reloadly data bundle (uses fixed amount matching `package_id` on the data operator).
     *
     * @param  array{phone: string, provider_code: string, package_id: string, reference: string, country_code?: string} $data
     * @return array{status: string, reference: string, provider_reference: string, phone: string, package: string, provider: string}
     */
    public function purchaseData(array $data): array
    {
        $reference = (string) ($data['reference'] ?? ('RLD_DATA_' . strtoupper(Str::random(10))));
        $countryCode = strtoupper((string) ($data['country_code'] ?? 'NG'));
        $phone = ltrim(preg_replace('/\s+/', '', (string) $data['phone']) ?? '', '+');

        $payload = [
            'operatorId' => (int) $data['provider_code'],
            'amount' => (float) $data['package_id'],
            'useLocalAmount' => true,
            'customIdentifier' => $reference,
            'recipientPhone' => [
                'countryCode' => $countryCode,
                'number' => $phone,
            ],
        ];

        $body = $this->request('POST', '/topups', $payload);
        $providerRef = (string) ($body['transactionId'] ?? ('RLD_' . strtoupper(Str::random(8))));
        $rawStatus = strtolower((string) ($body['status'] ?? 'successful'));

        return [
            'status' => $this->normalizeStatus($rawStatus),
            'reference' => $reference,
            'provider_reference' => $providerRef,
            'phone' => '+' . $phone,
            'package' => (string) $data['package_id'],
            'provider' => 'reloadly',
        ];
    }

    /**
     * Verify a Reloadly transaction by transaction ID or customIdentifier.
     *
     * @return array{status: string, reference: string, provider_reference: ?string, details: array, provider: string}
     */
    public function verifyTransaction(string $reference): array
    {
        if (ctype_digit($reference)) {
            $body = $this->request('GET', "/topups/reports/transactions/{$reference}");
            $tx = $body;
        } else {
            $body = $this->request('GET', '/topups/reports/transactions', [
                'customIdentifier' => $reference,
            ]);
            $tx = $body['content'][0] ?? $body;
        }

        $rawStatus = strtolower((string) ($tx['status'] ?? 'pending'));

        return [
            'status' => $this->normalizeStatus($rawStatus),
            'reference' => (string) ($tx['customIdentifier'] ?? $reference),
            'provider_reference' => isset($tx['transactionId']) ? (string) $tx['transactionId'] : null,
            'details' => is_array($tx) ? $tx : [],
            'provider' => 'reloadly',
        ];
    }

    /**
     * Obtain and cache an OAuth2 access token from Reloadly's auth server.
     */
    protected function getAccessToken(): string
    {
        if ($this->clientId === '' || $this->clientSecret === '') {
            throw new IntegrationException(
                'Reloadly OAuth2 client credentials are not configured.',
                'reloadly',
                'MISSING_CREDENTIALS',
                500
            );
        }

        $cacheKey = 'afripay:reloadly:oauth_token:' . ($this->sandbox ? 'sandbox' : 'live');

        return Cache::remember($cacheKey, now()->addMinutes(50), function (): string {
            $payload = [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'grant_type' => 'client_credentials',
                'audience' => $this->baseUrl,
            ];

            $startTime = microtime(true);

            try {
                $response = Http::acceptJson()
                    ->asJson()
                    ->timeout($this->timeout)
                    ->post($this->authUrl, $payload);
            } catch (ConnectionException $e) {
                throw new IntegrationException(
                    'Unable to authenticate with Reloadly OAuth server: ' . $e->getMessage(),
                    'reloadly',
                    'OAUTH_CONNECTION_ERROR',
                    503,
                    [],
                    $e
                );
            }

            $durationMs = (microtime(true) - $startTime) * 1000;
            $body = $response->json() ?? [];

            $this->logApiCall('reloadly', 'POST', '/oauth/token', ['audience' => $this->baseUrl], $response->status(), $body, $durationMs, $response->successful() ? 'info' : 'error');

            if (! $response->successful() || empty($body['access_token'])) {
                throw new IntegrationException(
                    (string) ($body['message'] ?? 'Reloadly OAuth2 token exchange failed.'),
                    'reloadly',
                    'OAUTH_FAILED',
                    $response->status() >= 400 ? $response->status() : 401
                );
            }

            return (string) $body['access_token'];
        });
    }

    /**
     * Execute an authenticated Reloadly API call.
     *
     * @param  array<string, mixed> $payload
     * @return array<string, mixed>
     */
    protected function request(string $method, string $endpoint, array $payload = []): array
    {
        $token = $this->getAccessToken();
        $url = $this->baseUrl . $endpoint;
        $startTime = microtime(true);

        try {
            $client = Http::withToken($token)
                ->withHeaders(['Accept' => 'application/com.reloadly.topups-v1+json'])
                ->asJson()
                ->timeout($this->timeout);

            /** @var Response $response */
            $response = strtoupper($method) === 'GET'
                ? $client->get($url, $payload)
                : $client->send(strtoupper($method), $url, ['json' => $payload]);
        } catch (ConnectionException $e) {
            $durationMs = (microtime(true) - $startTime) * 1000;
            $this->logApiCall('reloadly', $method, $endpoint, $payload, 0, ['error' => $e->getMessage()], $durationMs, 'error');

            throw new IntegrationException(
                'Unable to reach Reloadly API: ' . $e->getMessage(),
                'reloadly',
                'CONNECTION_ERROR',
                503,
                ['endpoint' => $endpoint],
                $e
            );
        }

        $durationMs = (microtime(true) - $startTime) * 1000;
        $json = $response->json();
        $body = is_array($json) ? $json : ['raw_body' => $response->body()];

        $this->logApiCall('reloadly', $method, $endpoint, $payload, $response->status(), $body, $durationMs, $response->successful() ? 'info' : 'error');

        if (! $response->successful()) {
            throw new IntegrationException(
                (string) ($body['message'] ?? 'Reloadly request failed.'),
                'reloadly',
                (string) ($body['errorCode'] ?? 'RELOADLY_ERROR'),
                $response->status(),
                ['endpoint' => $endpoint]
            );
        }

        return $body;
    }

    protected function normalizeStatus(string $status): string
    {
        return match ($status) {
            'successful', 'success', 'completed' => 'success',
            'failed', 'refunded', 'error' => 'failed',
            default => 'pending',
        };
    }
}
