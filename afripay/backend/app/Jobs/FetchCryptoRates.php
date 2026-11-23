<?php

namespace App\Jobs;

use App\Contracts\CryptoProviderInterface;
use App\Models\CryptoAsset;
use App\Models\CryptoRate;
use App\Models\ExchangeRate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * FetchCryptoRates
 *
 * Scheduled job that fetches the latest market cryptocurrency prices & USD/NGN
 * exchange rate via `CryptoProviderInterface`, caches them in Redis, and persists
 * active snapshots into `crypto_rates` and `exchange_rates` tables.
 */
class FetchCryptoRates implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var int[] */
    public array $backoff = [15, 60];

    /**
     * @param string[]|null $symbols Optional subset of symbols; defaults to all active CryptoAssets
     */
    public function __construct(public readonly ?array $symbols = null)
    {
        $this->onQueue('rates');
    }

    public function handle(CryptoProviderInterface $cryptoProvider): void
    {
        $assets = Schema::hasTable('crypto_assets')
            ? CryptoAsset::where('is_active', true)->get()->keyBy(fn (CryptoAsset $a) => strtoupper($a->symbol))
            : collect();

        $symbolList = $this->symbols !== null && $this->symbols !== []
            ? array_map('strtoupper', $this->symbols)
            : ($assets->isNotEmpty() ? $assets->keys()->all() : ['BTC', 'ETH', 'USDT']);

        $prices = $cryptoProvider->getAssetPrices($symbolList);
        $spreadPct = ((float) config('integrations.crypto.buy_spread', 0.015)) * 100;
        $ttlSeconds = (int) config('integrations.crypto.cache_ttl', 60);
        $expiresAt = now()->addSeconds(max(60, $ttlSeconds * 2));
        $usdNgnRate = null;

        foreach ($prices as $symbol => $rateData) {
            Cache::put("afripay:crypto:latest_rate:{$symbol}", $rateData, now()->addMinutes(5));

            if (isset($rateData['usd_ngn_rate']) && is_numeric($rateData['usd_ngn_rate'])) {
                $usdNgnRate = (float) $rateData['usd_ngn_rate'];
            }

            /** @var CryptoAsset|null $asset */
            $asset = $assets->get($symbol);
            if ($asset && Schema::hasTable('crypto_rates')) {
                // Deactivate previous active rates for this asset in USD & NGN
                CryptoRate::where('asset_id', $asset->id)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);

                // Persist NGN quote rate
                CryptoRate::create([
                    'asset_id' => $asset->id,
                    'buy_rate' => number_format((float) ($rateData['ngn_buy'] ?? $rateData['ngn'] ?? 0), 8, '.', ''),
                    'sell_rate' => number_format((float) ($rateData['ngn_sell'] ?? $rateData['ngn'] ?? 0), 8, '.', ''),
                    'market_rate' => number_format((float) ($rateData['ngn'] ?? 0), 8, '.', ''),
                    'spread_percentage' => number_format($spreadPct, 4, '.', ''),
                    'quote_currency' => 'NGN',
                    'source' => (string) ($rateData['source'] ?? 'provider'),
                    'is_active' => true,
                    'expires_at' => $expiresAt,
                ]);

                // Persist USD quote rate
                CryptoRate::create([
                    'asset_id' => $asset->id,
                    'buy_rate' => number_format((float) ($rateData['usd_buy'] ?? $rateData['usd'] ?? 0), 8, '.', ''),
                    'sell_rate' => number_format((float) ($rateData['usd_sell'] ?? $rateData['usd'] ?? 0), 8, '.', ''),
                    'market_rate' => number_format((float) ($rateData['usd'] ?? 0), 8, '.', ''),
                    'spread_percentage' => number_format($spreadPct, 4, '.', ''),
                    'quote_currency' => 'USD',
                    'source' => (string) ($rateData['source'] ?? 'provider'),
                    'is_active' => true,
                    'expires_at' => $expiresAt,
                ]);
            }
        }

        if ($usdNgnRate !== null && $usdNgnRate > 0 && Schema::hasTable('exchange_rates')) {
            ExchangeRate::updateOrCreate(
                ['from_currency' => 'USD', 'to_currency' => 'NGN'],
                [
                    'rate' => number_format($usdNgnRate, 8, '.', ''),
                    'source' => 'market_feed',
                    'is_active' => true,
                    'expires_at' => now()->addMinutes(15),
                ]
            );
        }

        Log::info('[Job:FetchCryptoRates] Updated crypto and FX rates', [
            'symbols' => array_keys($prices),
            'usd_ngn_rate' => $usdNgnRate,
        ]);
    }
}
