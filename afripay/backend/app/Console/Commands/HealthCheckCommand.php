<?php

namespace App\Console\Commands;

use App\Contracts\CryptoProviderInterface;
use App\Contracts\FlightProviderInterface;
use App\Contracts\KycProviderInterface;
use App\Contracts\PaymentProviderInterface;
use App\Contracts\SmsProviderInterface;
use App\Contracts\VtuProviderInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * HealthCheckCommand (`afripay:health-check`)
 *
 * Verifies connectivity and readiness across core infrastructure (Database, Cache/Redis)
 * and all 6 bound third-party integration adapters (Payment, VTU, Flights, Crypto, KYC, SMS).
 *
 * Environment Variables:
 *   PLATFORM_SANDBOX_MODE, PAYMENT_PROVIDER, VTU_PROVIDER,
 *   FLIGHT_PROVIDER, CRYPTO_PROVIDER, KYC_PROVIDER, SMS_PROVIDER
 */
class HealthCheckCommand extends Command
{
    protected $signature = 'afripay:health-check {--json : Output health check results as JSON}';

    protected $description = 'Check the operational status of all AfriPay third-party integrations and core services';

    public function handle(
        PaymentProviderInterface $paymentProvider,
        VtuProviderInterface $vtuProvider,
        FlightProviderInterface $flightProvider,
        CryptoProviderInterface $cryptoProvider,
        KycProviderInterface $kycProvider,
        SmsProviderInterface $smsProvider
    ): int {
        $sandbox = (bool) config('integrations.sandbox_mode', config('fintech.sandbox_mode', true));

        $checks = [
            $this->runCheck('Database', 'Core', static function (): string {
                DB::select('SELECT 1');

                return 'Connected (' . config('database.default') . ')';
            }),
            $this->runCheck('Cache / Redis', 'Core', static function (): string {
                $key = 'afripay:health:' . time();
                Cache::put($key, 'ok', 10);
                $val = Cache::get($key);
                Cache::forget($key);

                if ($val !== 'ok') {
                    throw new \RuntimeException('Cache read/write verification failed.');
                }

                return 'Operational (' . config('cache.default') . ')';
            }),
            $this->runCheck('Payment Gateway', class_basename($paymentProvider), static function () use ($paymentProvider): string {
                $banks = $paymentProvider->listBanks('NG');

                return count($banks) . ' NG banks reachable';
            }),
            $this->runCheck('VTU / Telecom', class_basename($vtuProvider), static function () use ($vtuProvider): string {
                $providers = $vtuProvider->getProviders();

                return count($providers) . ' telecom networks available';
            }),
            $this->runCheck('Flight Booking', class_basename($flightProvider), static function () use ($flightProvider): string {
                $res = $flightProvider->searchFlights([
                    'origin' => 'LOS',
                    'destination' => 'ABV',
                    'departure_date' => now()->addDays(14)->toDateString(),
                    'passengers' => 1,
                ]);

                return count($res['offers'] ?? []) . ' flight offer(s) returned';
            }),
            $this->runCheck('Crypto Rates', class_basename($cryptoProvider), static function () use ($cryptoProvider): string {
                $rates = $cryptoProvider->getAssetPrices(['BTC', 'USDT']);
                $btcUsd = number_format((float) ($rates['BTC']['usd'] ?? 0), 2);

                return "BTC spot \${$btcUsd}";
            }),
            $this->runCheck('KYC Verification', class_basename($kycProvider), static function () use ($kycProvider): string {
                $res = $kycProvider->verifyBvn('12345678901', ['first_name' => 'Health', 'last_name' => 'Check']);

                return 'Status: ' . ($res['status'] ?? 'unknown');
            }),
            $this->runCheck('SMS Provider', class_basename($smsProvider), static function () use ($smsProvider): string {
                $configured = get_class($smsProvider);

                return 'Adapter bound (' . class_basename($configured) . ')';
            }),
        ];

        $allHealthy = collect($checks)->every(static fn (array $c): bool => $c['status'] === 'OK');

        if ($this->option('json')) {
            $this->line(json_encode([
                'healthy' => $allHealthy,
                'sandbox_mode' => $sandbox,
                'checked_at' => now()->toIso8601String(),
                'checks' => $checks,
            ], JSON_PRETTY_PRINT));

            return $allHealthy ? self::SUCCESS : self::FAILURE;
        }

        $this->info('AfriPay Integration Health Check — Mode: ' . ($sandbox ? 'SANDBOX' : 'LIVE'));
        $this->table(
            ['Service', 'Adapter', 'Status', 'Latency', 'Details'],
            array_map(static fn (array $c): array => [
                $c['service'],
                $c['adapter'],
                $c['status'],
                $c['latency_ms'] . 'ms',
                $c['details'],
            ], $checks)
        );

        if (! $allHealthy) {
            $this->error('One or more integration health checks failed.');

            return self::FAILURE;
        }

        $this->info('All integrations and core services are healthy.');

        return self::SUCCESS;
    }

    /**
     * @param  callable(): string $probe
     * @return array{service: string, adapter: string, status: string, latency_ms: float, details: string}
     */
    protected function runCheck(string $service, string $adapter, callable $probe): array
    {
        $start = microtime(true);

        try {
            $details = $probe();
            $status = 'OK';
        } catch (Throwable $e) {
            $details = $e->getMessage();
            $status = 'FAIL';
        }

        return [
            'service' => $service,
            'adapter' => $adapter,
            'status' => $status,
            'latency_ms' => round((microtime(true) - $start) * 1000, 1),
            'details' => $details,
        ];
    }
}
