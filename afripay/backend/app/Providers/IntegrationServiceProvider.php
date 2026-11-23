<?php

namespace App\Providers;

use App\Contracts\CryptoProviderInterface;
use App\Contracts\FlightProviderInterface;
use App\Contracts\KycProviderInterface;
use App\Contracts\PaymentProviderInterface;
use App\Contracts\SmsProviderInterface;
use App\Contracts\VtuProviderInterface;
use App\Services\Integrations\Crypto\CryptoRateService;
use App\Services\Integrations\Crypto\MockCryptoService;
use App\Services\Integrations\Flights\DuffelFlightService;
use App\Services\Integrations\Flights\MockFlightService;
use App\Services\Integrations\Kyc\MockKycService;
use App\Services\Integrations\Payment\FlutterwaveService;
use App\Services\Integrations\Payment\MockPaymentService;
use App\Services\Integrations\Payment\PaystackService;
use App\Services\Integrations\Sms\MockSmsService;
use App\Services\Integrations\Sms\TermiiService;
use App\Services\Integrations\Vtu\MockVtuService;
use App\Services\Integrations\Vtu\ReloadlyService;
use App\Services\Integrations\Vtu\VtuNgService;
use Illuminate\Support\ServiceProvider;

/**
 * IntegrationServiceProvider
 *
 * Binds all third-party integration contracts to their active concrete or mock
 * adapters based on environment/config flags. Business services only type-hint
 * interfaces in `App\Contracts\*` and never hardcode a specific external provider.
 *
 * Required Environment Variables:
 *   PLATFORM_SANDBOX_MODE=true|false (when true, forces mock adapters across all domains)
 *   PAYMENT_PROVIDER=mock|paystack|flutterwave
 *   VTU_PROVIDER=mock|vtung|reloadly
 *   FLIGHT_PROVIDER=mock|duffel
 *   CRYPTO_PROVIDER=mock|live|coingecko
 *   KYC_PROVIDER=mock
 *   SMS_PROVIDER=mock|termii
 */
class IntegrationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->bindPaymentProvider();
        $this->bindVtuProvider();
        $this->bindFlightProvider();
        $this->bindCryptoProvider();
        $this->bindKycProvider();
        $this->bindSmsProvider();
    }

    public function boot(): void
    {
        //
    }

    protected function isGlobalSandbox(): bool
    {
        return (bool) config('integrations.sandbox_mode', config('fintech.sandbox_mode', true));
    }

    protected function bindPaymentProvider(): void
    {
        $this->app->singleton(PaymentProviderInterface::class, function () {
            $provider = strtolower((string) config('integrations.payment.provider', 'mock'));

            if ($this->isGlobalSandbox() || $provider === 'mock' || $provider === 'sandbox') {
                return new MockPaymentService();
            }

            return match ($provider) {
                'paystack' => new PaystackService(),
                'flutterwave' => new FlutterwaveService(),
                default => new MockPaymentService(),
            };
        });
    }

    protected function bindVtuProvider(): void
    {
        $this->app->singleton(VtuProviderInterface::class, function () {
            $provider = strtolower((string) config('integrations.vtu.provider', config('fintech.vtu.provider', 'mock')));

            if ($this->isGlobalSandbox() || $provider === 'mock' || $provider === 'sandbox') {
                return new MockVtuService();
            }

            return match ($provider) {
                'vtung' => new VtuNgService(),
                'reloadly' => new ReloadlyService(),
                default => new MockVtuService(),
            };
        });
    }

    protected function bindFlightProvider(): void
    {
        $this->app->singleton(FlightProviderInterface::class, function () {
            $provider = strtolower((string) config('integrations.flights.provider', config('fintech.flight.provider', 'mock')));

            if ($this->isGlobalSandbox() || $provider === 'mock' || $provider === 'sandbox') {
                return new MockFlightService();
            }

            return match ($provider) {
                'duffel' => new DuffelFlightService(),
                default => new MockFlightService(),
            };
        });
    }

    protected function bindCryptoProvider(): void
    {
        $this->app->singleton(CryptoProviderInterface::class, function () {
            $provider = strtolower((string) config('integrations.crypto.provider', config('fintech.crypto.provider', 'mock')));

            if ($this->isGlobalSandbox() || $provider === 'mock' || $provider === 'sandbox') {
                return new MockCryptoService();
            }

            return match ($provider) {
                'live', 'coingecko' => new CryptoRateService(),
                default => new MockCryptoService(),
            };
        });
    }

    protected function bindKycProvider(): void
    {
        $this->app->singleton(KycProviderInterface::class, function () {
            $provider = strtolower((string) config('integrations.kyc.provider', config('fintech.kyc.provider', 'mock')));

            if ($this->isGlobalSandbox() || $provider === 'mock' || $provider === 'sandbox') {
                return new MockKycService();
            }

            return new MockKycService();
        });
    }

    protected function bindSmsProvider(): void
    {
        $this->app->singleton(SmsProviderInterface::class, function () {
            $provider = strtolower((string) config('integrations.sms.provider', config('fintech.sms.provider', 'mock')));

            if ($this->isGlobalSandbox() || $provider === 'mock' || $provider === 'sandbox') {
                return new MockSmsService();
            }

            return match ($provider) {
                'termii' => new TermiiService(),
                default => new MockSmsService(),
            };
        });
    }
}
