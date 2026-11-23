<?php

namespace App\Services\Compliance;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * SanctionsScreeningService
 *
 * Screens individuals and entities against global/regional watchlists (OFAC, UN,
 * EU, CBN/NFIU PEP & Sanctions lists) during registration, KYC, and high-value
 * transactions.
 *
 *   - Sandbox mode: checks against deterministic local watchlist with fuzzy matching
 *   - Production mode: calls configurable external sanctions API endpoint
 *   - Logs every screening attempt and result to application logs and audit_logs
 */
class SanctionsScreeningService
{
    /**
     * Local sandbox watchlist for testing exact and fuzzy sanctions matches.
     */
    protected const SANDBOX_WATCHLIST = [
        ['name' => 'John Sanctioned',     'list' => 'OFAC_SDN',    'country' => 'XX'],
        ['name' => 'Jane Watchlist',      'list' => 'UN_SANCTIONS','country' => 'XX'],
        ['name' => 'Test Terrorist',      'list' => 'OFAC_SDN',    'country' => 'XX'],
        ['name' => 'Blocked Politician',  'list' => 'PEP_HIGH',    'country' => 'NG'],
        ['name' => 'Sanctioned Entity',   'list' => 'EU_SANCTIONS','country' => 'XX'],
    ];

    protected const FUZZY_SIMILARITY_THRESHOLD = 85.0;

    /**
     * Screen an individual or entity.
     *
     * @param array{
     *   user_id?: int|string|null,
     *   full_name: string,
     *   date_of_birth?: string|null,
     *   country?: string|null,
     *   document_number?: string|null,
     *   trigger?: string
     * } $subject
     *
     * @return array{
     *   status: string,
     *   matched: bool,
     *   matches: array<int, array<string, mixed>>,
     *   provider: string,
     *   screened_at: string
     * }
     */
    public function screen(array $subject): array
    {
        $sandbox = (bool) config('fintech.sandbox_mode', env('PLATFORM_SANDBOX_MODE', true));
        $apiUrl  = config('services.sanctions.url', env('SANCTIONS_API_URL'));

        $result = ($sandbox || empty($apiUrl))
            ? $this->screenSandbox($subject)
            : $this->screenExternalApi($subject, (string) $apiUrl);

        $this->logScreeningResult($subject, $result);

        return $result;
    }

    /**
     * Convenience wrapper for user registration screening.
     */
    public function screenOnRegistration(object $user): array
    {
        $fullName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: ($user->name ?? '');

        return $this->screen([
            'user_id'   => $user->id ?? null,
            'full_name' => $fullName,
            'country'   => $user->country_code ?? 'NG',
            'trigger'   => 'registration',
        ]);
    }

    /**
     * Convenience wrapper for KYC verification screening.
     */
    public function screenOnKyc(object $user, array $kycData = []): array
    {
        $fullName = $kycData['full_name']
            ?? trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''))
            ?: ($user->name ?? '');

        return $this->screen([
            'user_id'         => $user->id ?? null,
            'full_name'       => $fullName,
            'date_of_birth'   => $kycData['date_of_birth'] ?? null,
            'country'         => $kycData['country'] ?? ($user->country_code ?? 'NG'),
            'document_number' => $kycData['document_number'] ?? null,
            'trigger'         => 'kyc',
        ]);
    }

    /**
     * Convenience wrapper for high-value transaction screening.
     */
    public function screenOnHighValueTransaction(object $user, string $beneficiaryName, float $amount): array
    {
        return $this->screen([
            'user_id'   => $user->id ?? null,
            'full_name' => $beneficiaryName,
            'trigger'   => 'high_value_transaction:' . number_format($amount, 2, '.', ''),
        ]);
    }

    /**
     * Sandbox implementation using exact + Levenshtein/similar_text fuzzy matching.
     */
    protected function screenSandbox(array $subject): array
    {
        $inputName = strtolower(trim((string) ($subject['full_name'] ?? '')));
        $matches   = [];

        if ($inputName !== '') {
            foreach (self::SANDBOX_WATCHLIST as $entry) {
                $targetName = strtolower($entry['name']);
                $percent    = 0.0;
                similar_text($inputName, $targetName, $percent);

                if ($inputName === $targetName || $percent >= self::FUZZY_SIMILARITY_THRESHOLD) {
                    $matches[] = [
                        'matched_name' => $entry['name'],
                        'list'         => $entry['list'],
                        'country'      => $entry['country'],
                        'score'        => round($percent, 2),
                    ];
                }
            }
        }

        $matched = !empty($matches);

        return [
            'status'      => $matched ? 'flagged' : 'clear',
            'matched'     => $matched,
            'matches'     => $matches,
            'provider'    => 'sandbox_local_watchlist',
            'screened_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Production external sanctions API client.
     */
    protected function screenExternalApi(array $subject, string $apiUrl): array
    {
        $apiKey = (string) config('services.sanctions.api_key', env('SANCTIONS_API_KEY', ''));

        try {
            $response = Http::timeout(10)
                ->withToken($apiKey)
                ->acceptJson()
                ->post(rtrim($apiUrl, '/') . '/screen', [
                    'full_name'       => $subject['full_name'] ?? '',
                    'date_of_birth'   => $subject['date_of_birth'] ?? null,
                    'country'         => $subject['country'] ?? null,
                    'document_number' => $subject['document_number'] ?? null,
                ]);

            if ($response->successful()) {
                $body    = $response->json() ?? [];
                $matches = $body['matches'] ?? [];
                $matched = !empty($matches) || ($body['matched'] ?? false);

                return [
                    'status'      => $matched ? 'flagged' : 'clear',
                    'matched'     => $matched,
                    'matches'     => $matches,
                    'provider'    => 'external_sanctions_api',
                    'screened_at' => now()->toIso8601String(),
                ];
            }

            Log::error('External sanctions API returned non-2xx response', [
                'status' => $response->status(),
                'body'   => substr($response->body(), 0, 500),
            ]);
        } catch (\Throwable $e) {
            Log::error('External sanctions API call failed', [
                'error' => $e->getMessage(),
            ]);
        }

        // Fail-open to manual compliance review on provider outage
        return [
            'status'      => 'pending_manual_review',
            'matched'     => false,
            'matches'     => [],
            'provider'    => 'external_sanctions_api_fallback',
            'screened_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Persist every screening event to logs and audit_logs table.
     */
    protected function logScreeningResult(array $subject, array $result): void
    {
        $level = $result['matched'] ? 'warning' : 'info';
        Log::{$level}('Sanctions screening completed', [
            'user_id'  => $subject['user_id'] ?? null,
            'trigger'  => $subject['trigger'] ?? 'manual',
            'status'   => $result['status'],
            'matched'  => $result['matched'],
            'provider' => $result['provider'],
            'matches'  => count($result['matches']),
        ]);

        if (Schema::hasTable('audit_logs')) {
            $columns = Schema::getColumnListing('audit_logs');
            $record = array_filter([
                'user_id'     => $subject['user_id'] ?? null,
                'action'      => 'sanctions_screening:' . $result['status'],
                'entity_type' => 'user',
                'entity_id'   => $subject['user_id'] ?? null,
                'metadata'    => json_encode([
                    'trigger'  => $subject['trigger'] ?? 'manual',
                    'status'   => $result['status'],
                    'matched'  => $result['matched'],
                    'matches'  => $result['matches'],
                    'provider' => $result['provider'],
                ]),
                'created_at'  => now(),
                'updated_at'  => now(),
            ], fn ($v, $k) => in_array($k, $columns, true), ARRAY_FILTER_USE_BOTH);

            DB::table('audit_logs')->insert($record);
        }
    }
}
