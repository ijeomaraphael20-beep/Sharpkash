<?php

namespace App\Contracts;

/**
 * VtuProviderInterface
 *
 * Contract for Virtual Top-Up (airtime & data) provider adapters.
 * Implementations: VtuNgService, ReloadlyService, MockVtuService
 *
 * Required ENV vars:
 *   VTU_PROVIDER=vtung|reloadly|mock
 *   VTUNG_API_KEY, VTUNG_BASE_URL
 *   RELOADLY_CLIENT_ID, RELOADLY_CLIENT_SECRET, RELOADLY_ENV=production|sandbox
 */
interface VtuProviderInterface
{
    /**
     * Get all supported telecom providers/networks.
     *
     * @return array<int, array{code: string, name: string, country: string, logo?: string}>
     */
    public function getProviders(): array;

    /**
     * Purchase airtime for a phone number.
     *
     * @param  array{phone: string, provider_code: string, amount: float, reference: string} $data
     * @return array{status: string, reference: string, provider_reference: string, phone: string, amount: float}
     */
    public function purchaseAirtime(array $data): array;

    /**
     * Get available data packages for a network provider.
     *
     * @return array<int, array{id: string|int, name: string, size: string, price: float, validity: string}>
     */
    public function getDataPackages(string $providerCode): array;

    /**
     * Purchase a data bundle.
     *
     * @param  array{phone: string, provider_code: string, package_id: string, reference: string} $data
     * @return array{status: string, reference: string, provider_reference: string, phone: string, package: string}
     */
    public function purchaseData(array $data): array;

    /**
     * Verify/check status of a VTU transaction.
     *
     * @return array{status: string, reference: string, provider_reference?: string, details?: array}
     */
    public function verifyTransaction(string $reference): array;
}
