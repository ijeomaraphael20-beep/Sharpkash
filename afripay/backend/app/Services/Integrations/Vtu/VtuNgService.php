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
 * VtuNgService
 *
 * Concrete VtuProviderInterface implementation for the VTU.ng Nigerian telecom API.
 * Supports MTN, Airtel, Glo, and 9mobile airtime & data purchases with status polling
 * and sandbox mode support.
 *
 * Required Environment Variables:
 *   VTU_PROVIDER=vtung
 *   VTUNG_BASE_URL=https://vtu.ng/wp-json/api/v1
 *   VTUNG_API_KEY=...              (API key sent via X-API-Key header)
 *   VTUNG_USERNAME=...             (Optional legacy auth username)
 *   VTUNG_PASSWORD=...             (Optional legacy auth password)
 *   VTUNG_SANDBOX=true|false
 */
class VtuNgService implements VtuProviderInterface
{
    use LogsIntegrationCalls;

    private string $baseUrl;

    private string $apiKey;

    private string $username;

    private string $password;

    private bool $sandbox;

    private int $timeout;

    /**
     * Canonical provider code mapping for VTU.ng network IDs.
     *
     * @var array<string, array{network_id: string, name: string, country: string}>
     */
    private const PROVIDERS = [
        'mtn' => ['network_id' => 'mtn', 'name' => 'MTN Nigeria', 'country' => 'NG'],
        'airtel' => ['network_id' => 'airtel', 'name' => 'Airtel Nigeria', 'country' => 'NG'],
        'glo' => ['network_id' => 'glo', 'name' => 'Globacom (Glo)', 'country' => 'NG'],
        '9mobile' => ['network_id' => 'etisalat', 'name' => '9mobile', 'country' => 'NG'],
    ];

    public function __construct()
    {
        $this->sandbox = (bool) config('integrations.vtu.vtung.sandbox', config('integrations.sandbox_mode', true));
        $this->baseUrl = rtrim((string) config('integrations.vtu.vtung.base_url', 'https://vtu.ng/wp-json/api/v1'), '/');
        $this->apiKey = (string) config('integrations.vtu.vtung.api_key', '');
        $this->username = (string) config('integrations.vtu.vtung.username', '');
        $this->password = (string) config('integrations.vtu.vtung.password', '');
        $this->timeout = (int) config('integrations.timeout', 30);
    }

    /**
     * Get supported Nigerian telecom networks.
     *
     * @return array<int, array{code: string, name: string, country: string, network_id: string}>
     */
    public function getProviders(): array
    {
        $providers = [];

        foreach (self::PROVIDERS as $code => $meta) {
            $providers[] = [
                'code' => $code,
                'name' => $meta['name'],
                'country' => $meta['country'],
                'network_id' => $meta['network_id'],
            ];
        }

        return $providers;
    }

    /**
     * Purchase airtime on a Nigerian mobile network via VTU.ng.
     *
     * @param  array{phone: string, provider_code: string, amount: float, reference: string} $data
     * @return array{status: string, reference: string, provider_reference: string, phone: string, amount: float, provider: string}
     */
    public function purchaseAirtime(array $data): array
    {
        $networkId = $this->resolveNetworkId($data['provider_code']);
        $phone = $this->normalizeNigerianPhone($data['phone']);
        $amount = (float) $data['amount'];
        $reference = (string) ($data['reference'] ?? ('VTU_AIR_' . strtoupper(Str::random(10))));

        if ($this->sandbox && $this->apiKey === '') {
            return $this->sandboxResponse('airtime', $reference, $phone, $amount);
        }

        $params = $this->withAuthParams([
            'phone' => $phone,
            'network_id' => $networkId,
            'amount' => $amount,
            'request_id' => $reference,
        ]);

        $body = $this->request('GET', '/airtime', $params);
        $orderData = $body['data'] ?? [];
        $providerRef = (string) ($orderData['order_id'] ?? $orderData['reference'] ?? ('VTUNG_' . strtoupper(Str::random(8))));
        $status = $this->normalizeStatus((string) ($body['code'] ?? ''), (string) ($orderData['status'] ?? ''));

        $result = [
            'status' => $status,
            'reference' => $reference,
            'provider_reference' => $providerRef,
            'phone' => $phone,
            'amount' => $amount,
            'provider' => 'vtung',
        ];

        Cache::put("afripay:vtung:tx:{$reference}", $result, now()->addDays(2));

        return $result;
    }

    /**
     * Retrieve data bundle packages for a given network provider.
     *
     * @return array<int, array{id: string, name: string, size: string, price: float, validity: string, provider_code: string}>
     */
    public function getDataPackages(string $providerCode): array
    {
        $normalizedCode = strtolower($providerCode);
        $networkId = $this->resolveNetworkId($normalizedCode);

        return Cache::remember("afripay:vtung:packages:{$normalizedCode}", now()->addMinutes(30), function () use ($normalizedCode, $networkId): array {
            if ($this->sandbox && $this->apiKey === '') {
                return (new MockVtuService())->getDataPackages($normalizedCode);
            }

            try {
                $body = $this->request('GET', '/variations/data', $this->withAuthParams([
                    'network_id' => $networkId,
                ]));
                $variations = $body['data'] ?? [];

                if (is_array($variations) && $variations !== []) {
                    return array_values(array_map(static function (array $item) use ($normalizedCode): array {
                        return [
                            'id' => (string) ($item['variation_id'] ?? $item['id'] ?? ''),
                            'name' => (string) ($item['name'] ?? $item['data_plan'] ?? ''),
                            'size' => (string) ($item['size'] ?? $item['data_plan'] ?? ''),
                            'price' => (float) ($item['price'] ?? $item['amount'] ?? 0),
                            'validity' => (string) ($item['validity'] ?? '30 days'),
                            'provider_code' => $normalizedCode,
                        ];
                    }, $variations));
                }
            } catch (IntegrationException $e) {
                $this->logApiCall('vtung', 'GET', '/variations/data', ['network_id' => $networkId], 0, ['fallback_reason' => $e->getMessage()], null, 'warning');
            }

            return $this->defaultVariations($normalizedCode);
        });
    }

    /**
     * Purchase a data bundle via VTU.ng.
     *
     * @param  array{phone: string, provider_code: string, package_id: string, reference: string} $data
     * @return array{status: string, reference: string, provider_reference: string, phone: string, package: string, provider: string}
     */
    public function purchaseData(array $data): array
    {
        $networkId = $this->resolveNetworkId($data['provider_code']);
        $phone = $this->normalizeNigerianPhone($data['phone']);
        $variationId = (string) $data['package_id'];
        $reference = (string) ($data['reference'] ?? ('VTU_DATA_' . strtoupper(Str::random(10))));

        if ($this->sandbox && $this->apiKey === '') {
            return $this->sandboxResponse('data', $reference, $phone, 0.0, $variationId);
        }

        $params = $this->withAuthParams([
            'phone' => $phone,
            'network_id' => $networkId,
            'variation_id' => $variationId,
            'request_id' => $reference,
        ]);

        $body = $this->request('GET', '/data', $params);
        $orderData = $body['data'] ?? [];
        $providerRef = (string) ($orderData['order_id'] ?? $orderData['reference'] ?? ('VTUNG_' . strtoupper(Str::random(8))));
        $status = $this->normalizeStatus((string) ($body['code'] ?? ''), (string) ($orderData['status'] ?? ''));

        $result = [
            'status' => $status,
            'reference' => $reference,
            'provider_reference' => $providerRef,
            'phone' => $phone,
            'package' => $variationId,
            'provider' => 'vtung',
        ];

        Cache::put("afripay:vtung:tx:{$reference}", $result, now()->addDays(2));

        return $result;
    }

    /**
     * Verify/poll the status of a VTU.ng transaction.
     *
     * @return array{status: string, reference: string, provider_reference: ?string, details: array, provider: string}
     */
    public function verifyTransaction(string $reference): array
    {
        $cached = Cache::get("afripay:vtung:tx:{$reference}");
        $orderId = is_array($cached) ? ($cached['provider_reference'] ?? $reference) : $reference;

        if ($this->sandbox && $this->apiKey === '') {
            return [
                'status' => $cached['status'] ?? 'success',
                'reference' => $reference,
                'provider_reference' => $orderId,
                'details' => is_array($cached) ? $cached : ['sandbox' => true],
                'provider' => 'vtung',
            ];
        }

        $body = $this->request('GET', '/requery', $this->withAuthParams([
            'order_id' => $orderId,
            'request_id' => $reference,
        ]));

        $orderData = $body['data'] ?? [];

        return [
            'status' => $this->normalizeStatus((string) ($body['code'] ?? ''), (string) ($orderData['status'] ?? '')),
            'reference' => $reference,
            'provider_reference' => (string) ($orderData['order_id'] ?? $orderId),
            'details' => is_array($orderData) ? $orderData : [],
            'provider' => 'vtung',
        ];
    }

    /**
     * @param  array<string, mixed> $params
     * @return array<string, mixed>
     */
    protected function request(string $method, string $endpoint, array $params = []): array
    {
        $startTime = microtime(true);
        $url = $this->baseUrl . $endpoint;

        $headers = ['Accept' => 'application/json'];
        if ($this->apiKey !== '') {
            $headers['X-API-Key'] = $this->apiKey;
            $headers['Authorization'] = 'Bearer ' . $this->apiKey;
        }

        try {
            /** @var Response $response */
            $response = Http::withHeaders($headers)
                ->timeout($this->timeout)
                ->retry(2, 300, static fn ($e) => $e instanceof ConnectionException, throw: false)
                ->get($url, $params);
        } catch (ConnectionException $e) {
            $durationMs = (microtime(true) - $startTime) * 1000;
            $this->logApiCall('vtung', $method, $endpoint, $params, 0, ['error' => $e->getMessage()], $durationMs, 'error');

            throw new IntegrationException(
                'Unable to reach VTU.ng API: ' . $e->getMessage(),
                'vtung',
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

        $this->logApiCall('vtung', $method, $endpoint, $params, $statusCode, $body, $durationMs, $response->successful() ? 'info' : 'error');

        $apiCode = strtolower((string) ($body['code'] ?? ''));

        if (! $response->successful() || $apiCode === 'failure' || $apiCode === 'error') {
            throw new IntegrationException(
                (string) ($body['message'] ?? 'VTU.ng request failed.'),
                'vtung',
                strtoupper($apiCode ?: 'VTUNG_ERROR'),
                $statusCode >= 400 ? $statusCode : 502,
                ['endpoint' => $endpoint]
            );
        }

        return $body;
    }

    /**
     * @param  array<string, mixed> $params
     * @return array<string, mixed>
     */
    protected function withAuthParams(array $params): array
    {
        if ($this->username !== '' && $this->password !== '') {
            $params['username'] = $this->username;
            $params['password'] = $this->password;
        }

        return $params;
    }

    protected function resolveNetworkId(string $providerCode): string
    {
        $key = strtolower(trim($providerCode));

        if (! isset(self::PROVIDERS[$key])) {
            throw new IntegrationException(
                "Unsupported VTU.ng telecom provider: {$providerCode}",
                'vtung',
                'UNSUPPORTED_PROVIDER',
                422
            );
        }

        return self::PROVIDERS[$key]['network_id'];
    }

    protected function normalizeNigerianPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '234') && strlen($digits) === 13) {
            return '0' . substr($digits, 3);
        }

        return $digits;
    }

    protected function normalizeStatus(string $code, string $orderStatus): string
    {
        $combined = strtolower($orderStatus !== '' ? $orderStatus : $code);

        return match (true) {
            in_array($combined, ['success', 'completed', 'completed-api', 'delivered'], true) => 'success',
            in_array($combined, ['failed', 'failure', 'refunded', 'cancelled'], true) => 'failed',
            default => 'pending',
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function sandboxResponse(string $type, string $reference, string $phone, float $amount, string $package = ''): array
    {
        $providerRef = 'VTUNG_SBX_' . strtoupper(Str::random(10));
        $result = [
            'status' => 'success',
            'reference' => $reference,
            'provider_reference' => $providerRef,
            'phone' => $phone,
            'provider' => 'vtung',
            'sandbox' => true,
        ];

        if ($type === 'airtime') {
            $result['amount'] = $amount;
        } else {
            $result['package'] = $package;
        }

        Cache::put("afripay:vtung:tx:{$reference}", $result, now()->addDays(2));
        $this->logApiCall('vtung', 'POST', "/sandbox/{$type}", ['phone' => $phone], 200, $result);

        return $result;
    }

    /**
     * @return array<int, array{id: string, name: string, size: string, price: float, validity: string, provider_code: string}>
     */
    protected function defaultVariations(string $providerCode): array
    {
        $catalog = [
            'mtn' => [
                ['id' => 'mtn-10mb-100', 'name' => 'MTN 500MB SME (30 Days)', 'size' => '500MB', 'price' => 150.0, 'validity' => '30 days'],
                ['id' => 'mtn-20hrs-1500', 'name' => 'MTN 1GB SME (30 Days)', 'size' => '1GB', 'price' => 290.0, 'validity' => '30 days'],
                ['id' => 'mtn-2gb-sme', 'name' => 'MTN 2GB SME (30 Days)', 'size' => '2GB', 'price' => 580.0, 'validity' => '30 days'],
                ['id' => 'mtn-5gb-sme', 'name' => 'MTN 5GB SME (30 Days)', 'size' => '5GB', 'price' => 1450.0, 'validity' => '30 days'],
                ['id' => 'mtn-10gb-sme', 'name' => 'MTN 10GB Corporate (30 Days)', 'size' => '10GB', 'price' => 2900.0, 'validity' => '30 days'],
            ],
            'airtel' => [
                ['id' => 'airt-500mb', 'name' => 'Airtel 500MB (30 Days)', 'size' => '500MB', 'price' => 160.0, 'validity' => '30 days'],
                ['id' => 'airt-1gb', 'name' => 'Airtel 1GB (30 Days)', 'size' => '1GB', 'price' => 300.0, 'validity' => '30 days'],
                ['id' => 'airt-2gb', 'name' => 'Airtel 2GB (30 Days)', 'size' => '2GB', 'price' => 600.0, 'validity' => '30 days'],
                ['id' => 'airt-5gb', 'name' => 'Airtel 5GB (30 Days)', 'size' => '5GB', 'price' => 1500.0, 'validity' => '30 days'],
            ],
            'glo' => [
                ['id' => 'glo-500mb', 'name' => 'Glo 500MB Corporate (30 Days)', 'size' => '500MB', 'price' => 140.0, 'validity' => '30 days'],
                ['id' => 'glo-1gb', 'name' => 'Glo 1GB Corporate (30 Days)', 'size' => '1GB', 'price' => 270.0, 'validity' => '30 days'],
                ['id' => 'glo-2gb', 'name' => 'Glo 2GB Corporate (30 Days)', 'size' => '2GB', 'price' => 540.0, 'validity' => '30 days'],
                ['id' => 'glo-5gb', 'name' => 'Glo 5GB Corporate (30 Days)', 'size' => '5GB', 'price' => 1350.0, 'validity' => '30 days'],
            ],
            '9mobile' => [
                ['id' => '9mob-500mb', 'name' => '9mobile 500MB (30 Days)', 'size' => '500MB', 'price' => 130.0, 'validity' => '30 days'],
                ['id' => '9mob-1gb', 'name' => '9mobile 1GB (30 Days)', 'size' => '1GB', 'price' => 250.0, 'validity' => '30 days'],
                ['id' => '9mob-2gb', 'name' => '9mobile 2GB (30 Days)', 'size' => '2GB', 'price' => 500.0, 'validity' => '30 days'],
                ['id' => '9mob-5gb', 'name' => '9mobile 5GB (30 Days)', 'size' => '5GB', 'price' => 1250.0, 'validity' => '30 days'],
            ],
        ];

        $plans = $catalog[$providerCode] ?? [];

        return array_map(static fn (array $plan): array => array_merge($plan, ['provider_code' => $providerCode]), $plans);
    }
}
