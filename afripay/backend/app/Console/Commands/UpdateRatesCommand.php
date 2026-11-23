<?php

namespace App\Console\Commands;

use App\Contracts\CryptoProviderInterface;
use App\Jobs\FetchCryptoRates;
use Illuminate\Console\Command;
use Throwable;

/**
 * UpdateRatesCommand (`afripay:update-rates`)
 *
 * Fetches latest cryptocurrency market rates and USD/NGN exchange rate via
 * the bound CryptoProviderInterface, caches them in Redis, and persists snapshots
 * into `crypto_rates` and `exchange_rates`.
 *
 * Environment Variables:
 *   PLATFORM_SANDBOX_MODE=true|false
 *   CRYPTO_PROVIDER=mock|live
 *   COINGECKO_API_URL, COINGECKO_API_KEY, USD_NGN_RATE
 */
class UpdateRatesCommand extends Command
{
    protected $signature = 'afripay:update-rates
        {--symbols= : Comma-separated crypto symbols (defaults to all active assets)}
        {--queue : Dispatch FetchCryptoRates job asynchronously}';

    protected $description = 'Fetch and cache the latest cryptocurrency and fiat exchange rates';

    public function handle(CryptoProviderInterface $cryptoProvider): int
    {
        $rawSymbols = (string) ($this->option('symbols') ?? '');
        $symbols = $rawSymbols !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $rawSymbols))))
            : null;

        if ($this->option('queue')) {
            FetchCryptoRates::dispatch($symbols);
            $this->info('FetchCryptoRates job dispatched to queue.');

            return self::SUCCESS;
        }

        $this->info('Fetching latest crypto & FX rates...');

        try {
            $job = new FetchCryptoRates($symbols);
            $job->handle($cryptoProvider);

            $displaySymbols = $symbols ?? ['BTC', 'ETH', 'USDT'];
            $rates = $cryptoProvider->getAssetPrices($displaySymbols);

            $rows = [];
            foreach ($rates as $symbol => $data) {
                $rows[] = [
                    $symbol,
                    '$' . number_format((float) ($data['usd'] ?? 0), 2),
                    '₦' . number_format((float) ($data['ngn'] ?? 0), 2),
                    '₦' . number_format((float) ($data['ngn_buy'] ?? 0), 2),
                    '₦' . number_format((float) ($data['ngn_sell'] ?? 0), 2),
                    (string) ($data['source'] ?? 'unknown'),
                ];
            }

            $this->table(['Asset', 'USD Spot', 'NGN Spot', 'NGN Buy', 'NGN Sell', 'Source'], $rows);
            $this->info('Rates updated and cached successfully.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Failed to update rates: ' . $e->getMessage());

            return self::FAILURE;
        }
    }
}
