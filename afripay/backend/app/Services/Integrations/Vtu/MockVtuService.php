<?php

namespace App\Services\Integrations\Vtu;

use App\Contracts\VtuProviderInterface;
use App\Exceptions\IntegrationException;
use App\Services\Integrations\Concerns\LogsIntegrationCalls;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * MockVtuService
 *
 * Development & sandbox adapter for VtuProviderInterface.
 * Provides realistic Nigerian data packages across MTN, Airtel, Glo, and 9mobile
 * and simulates deterministic airtime and data purchases.
 *
 * Required Environment Variables:
 *   PLATFORM_SANDBOX_MODE=true  (or VTU_PROVIDER=mock)
 */
class MockVtuService implements VtuProviderInterface
{
    use LogsIntegrationCalls;

    /**
     * Return Nigeria's 4 major mobile network operators.
     *
     * @return array<int, array{code: string, name: string, country: string, logo: string}>
     */
    public function getProviders(): array
    {
        return [
            ['code' => 'mtn', 'name' => 'MTN Nigeria', 'country' => 'NG', 'logo' => '/assets/telecoms/mtn.svg'],
            ['code' => 'airtel', 'name' => 'Airtel Nigeria', 'country' => 'NG', 'logo' => '/assets/telecoms/airtel.svg'],
            ['code' => 'glo', 'name' => 'Globacom (Glo)', 'country' => 'NG', 'logo' => '/assets/telecoms/glo.svg'],
            ['code' => '9mobile', 'name' => '9mobile', 'country' => 'NG', 'logo' => '/assets/telecoms/9mobile.svg'],
        ];
    }

    /**
     * Simulate an airtime purchase.
     *
     * @param  array{phone: string, provider_code: string, amount: float, reference?: string} $data
     * @return array{status: string, reference: string, provider_reference: string, phone: string, amount: float, provider: string, sandbox: bool}
     */
    public function purchaseAirtime(array $data): array
    {
        $reference = (string) ($data['reference'] ?? ('MOCK_AIR_' . strtoupper(Str::random(10))));
        $phone = (string) ($data['phone'] ?? '');
        $amount = (float) ($data['amount'] ?? 0);

        if ($amount < 50) {
            throw new IntegrationException(
                'Minimum airtime purchase amount is ₦50.',
                'mock_vtu',
                'INVALID_AMOUNT',
                422
            );
        }

        $result = [
            'status' => str_starts_with(strtoupper($reference), 'FAIL_') ? 'failed' : 'success',
            'reference' => $reference,
            'provider_reference' => 'MOCK_VTU_' . strtoupper(Str::random(10)),
            'phone' => $phone,
            'amount' => $amount,
            'provider_code' => strtolower((string) ($data['provider_code'] ?? 'mtn')),
            'provider' => 'mock',
            'sandbox' => true,
            'completed_at' => now()->toIso8601String(),
        ];

        Cache::put("afripay:mock_vtu:{$reference}", $result, now()->addHours(24));
        $this->logApiCall('mock_vtu', 'POST', '/mock/vtu/airtime', $data, 200, $result);

        return $result;
    }

    /**
     * Return realistic predefined data packages for MTN, Airtel, Glo, and 9mobile.
     *
     * @return array<int, array{id: string, name: string, size: string, price: float, validity: string, provider_code: string}>
     */
    public function getDataPackages(string $providerCode): array
    {
        $code = strtolower(trim($providerCode));
        if ($code === 'etisalat' || $code === '9mobile-ng') {
            $code = '9mobile';
        } elseif (str_ends_with($code, '-ng')) {
            $code = substr($code, 0, -3);
        }

        $catalog = [
            'mtn' => [
                ['id' => 'mtn-500mb-30d', 'name' => 'MTN 500MB SME', 'size' => '500MB', 'price' => 150.0, 'validity' => '30 days'],
                ['id' => 'mtn-1gb-30d', 'name' => 'MTN 1GB SME', 'size' => '1GB', 'price' => 290.0, 'validity' => '30 days'],
                ['id' => 'mtn-2gb-30d', 'name' => 'MTN 2GB SME', 'size' => '2GB', 'price' => 580.0, 'validity' => '30 days'],
                ['id' => 'mtn-3gb-30d', 'name' => 'MTN 3GB SME', 'size' => '3GB', 'price' => 870.0, 'validity' => '30 days'],
                ['id' => 'mtn-5gb-30d', 'name' => 'MTN 5GB SME', 'size' => '5GB', 'price' => 1450.0, 'validity' => '30 days'],
                ['id' => 'mtn-10gb-30d', 'name' => 'MTN 10GB Corporate', 'size' => '10GB', 'price' => 2900.0, 'validity' => '30 days'],
                ['id' => 'mtn-20gb-30d', 'name' => 'MTN 20GB Monthly', 'size' => '20GB', 'price' => 5500.0, 'validity' => '30 days'],
            ],
            'airtel' => [
                ['id' => 'airtel-500mb-30d', 'name' => 'Airtel 500MB Corporate', 'size' => '500MB', 'price' => 160.0, 'validity' => '30 days'],
                ['id' => 'airtel-1gb-30d', 'name' => 'Airtel 1GB Corporate', 'size' => '1GB', 'price' => 300.0, 'validity' => '30 days'],
                ['id' => 'airtel-2gb-30d', 'name' => 'Airtel 2GB Corporate', 'size' => '2GB', 'price' => 600.0, 'validity' => '30 days'],
                ['id' => 'airtel-5gb-30d', 'name' => 'Airtel 5GB Corporate', 'size' => '5GB', 'price' => 1500.0, 'validity' => '30 days'],
                ['id' => 'airtel-10gb-30d', 'name' => 'Airtel 10GB Monthly', 'size' => '10GB', 'price' => 3000.0, 'validity' => '30 days'],
                ['id' => 'airtel-20gb-30d', 'name' => 'Airtel 20GB Monthly', 'size' => '20GB', 'price' => 5800.0, 'validity' => '30 days'],
            ],
            'glo' => [
                ['id' => 'glo-500mb-30d', 'name' => 'Glo 500MB Corporate', 'size' => '500MB', 'price' => 140.0, 'validity' => '30 days'],
                ['id' => 'glo-1gb-30d', 'name' => 'Glo 1GB Corporate', 'size' => '1GB', 'price' => 270.0, 'validity' => '30 days'],
                ['id' => 'glo-2gb-30d', 'name' => 'Glo 2GB Corporate', 'size' => '2GB', 'price' => 540.0, 'validity' => '30 days'],
                ['id' => 'glo-5gb-30d', 'name' => 'Glo 5GB Corporate', 'size' => '5GB', 'price' => 1350.0, 'validity' => '30 days'],
                ['id' => 'glo-10gb-30d', 'name' => 'Glo 10GB Corporate', 'size' => '10GB', 'price' => 2700.0, 'validity' => '30 days'],
            ],
            '9mobile' => [
                ['id' => '9mobile-500mb-30d', 'name' => '9mobile 500MB', 'size' => '500MB', 'price' => 130.0, 'validity' => '30 days'],
                ['id' => '9mobile-1gb-30d', 'name' => '9mobile 1GB', 'size' => '1GB', 'price' => 250.0, 'validity' => '30 days'],
                ['id' => '9mobile-2gb-30d', 'name' => '9mobile 2GB', 'size' => '2GB', 'price' => 500.0, 'validity' => '30 days'],
                ['id' => '9mobile-5gb-30d', 'name' => '9mobile 5GB', 'size' => '5GB', 'price' => 1250.0, 'validity' => '30 days'],
                ['id' => '9mobile-10gb-30d', 'name' => '9mobile 10GB', 'size' => '10GB', 'price' => 2500.0, 'validity' => '30 days'],
            ],
        ];

        if (! isset($catalog[$code])) {
            throw new IntegrationException(
                "Unknown telecom provider code: {$providerCode}",
                'mock_vtu',
                'UNKNOWN_PROVIDER',
                404
            );
        }

        return array_map(
            static fn (array $pkg): array => array_merge($pkg, ['provider_code' => $code]),
            $catalog[$code]
        );
    }

    /**
     * Simulate a data bundle purchase with confirmation.
     *
     * @param  array{phone: string, provider_code: string, package_id: string, reference?: string} $data
     * @return array{status: string, reference: string, provider_reference: string, phone: string, package: string, package_name: string, price: float, provider: string, sandbox: bool}
     */
    public function purchaseData(array $data): array
    {
        $code = strtolower(trim((string) ($data['provider_code'] ?? 'mtn')));
        if ($code === 'etisalat' || $code === '9mobile-ng') {
            $code = '9mobile';
        } elseif (str_ends_with($code, '-ng')) {
            $code = substr($code, 0, -3);
        }

        $packages = $this->getDataPackages($code);
        $packageId = (string) ($data['package_id'] ?? '');
        $selected = collect($packages)->firstWhere('id', $packageId);

        if ($selected === null) {
            // Support seeded database package codes (e.g. airtel-1gb-7d, glo-3.9gb-30d, 9mobile-1.5gb-30d)
            if ($packageId !== '' && str_starts_with(strtolower($packageId), $code . '-')) {
                $selected = [
                    'id'       => $packageId,
                    'name'     => strtoupper($code) . ' ' . strtoupper($packageId),
                    'size'     => strtoupper($packageId),
                    'price'    => (float) ($data['amount'] ?? 500.0),
                    'validity' => '30 days',
                ];
            } else {
                throw new IntegrationException(
                    "Data package '{$packageId}' not found for provider '{$code}'.",
                    'mock_vtu',
                    'PACKAGE_NOT_FOUND',
                    404
                );
            }
        }

        $reference = (string) ($data['reference'] ?? ('MOCK_DATA_' . strtoupper(Str::random(10))));

        $result = [
            'status' => str_starts_with(strtoupper($reference), 'FAIL_') ? 'failed' : 'success',
            'reference' => $reference,
            'provider_reference' => 'MOCK_DATA_PROV_' . strtoupper(Str::random(10)),
            'phone' => (string) $data['phone'],
            'package' => (string) $selected['id'],
            'package_name' => (string) $selected['name'],
            'size' => (string) $selected['size'],
            'price' => (float) $selected['price'],
            'validity' => (string) $selected['validity'],
            'provider' => 'mock',
            'sandbox' => true,
            'completed_at' => now()->toIso8601String(),
        ];

        Cache::put("afripay:mock_vtu:{$reference}", $result, now()->addHours(24));
        $this->logApiCall('mock_vtu', 'POST', '/mock/vtu/data', $data, 200, $result);

        return $result;
    }

    /**
     * Verify a simulated VTU transaction.
     *
     * @return array{status: string, reference: string, provider_reference: string, details: array, provider: string}
     */
    public function verifyTransaction(string $reference): array
    {
        $cached = Cache::get("afripay:mock_vtu:{$reference}");

        $response = [
            'status' => is_array($cached) ? (string) ($cached['status'] ?? 'success') : 'success',
            'reference' => $reference,
            'provider_reference' => is_array($cached)
                ? (string) ($cached['provider_reference'] ?? ('MOCK_VTU_' . substr(md5($reference), 0, 10)))
                : 'MOCK_VTU_' . substr(md5($reference), 0, 10),
            'details' => is_array($cached) ? $cached : ['sandbox' => true],
            'provider' => 'mock',
        ];

        $this->logApiCall('mock_vtu', 'GET', '/mock/vtu/verify/' . $reference, [], 200, $response);

        return $response;
    }
}
