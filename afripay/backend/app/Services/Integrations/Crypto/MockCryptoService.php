<?php

namespace App\Services\Integrations\Crypto;

use App\Contracts\CryptoProviderInterface;
use App\Services\Integrations\Concerns\LogsIntegrationCalls;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * MockCryptoService
 *
 * Development & sandbox implementation of CryptoProviderInterface.
 * - Realistic baseline prices (BTC ~$45,000, ETH ~$2,500, USDT ~$1.00)
 * - Mock NGN/USD exchange rate (~₦1,600/USD)
 * - Buy/sell spreads & platform commission applied identically to production
 * - Deterministic mock deposit addresses per user/symbol/network
 * - Simulated withdrawal confirmations & txhash status tracking
 *
 * Required Environment Variables:
 *   PLATFORM_SANDBOX_MODE=true  (or CRYPTO_PROVIDER=mock)
 *   USD_NGN_RATE=1600
 *   CRYPTO_BUY_SPREAD=0.015
 *   CRYPTO_SELL_SPREAD=0.015
 *   CRYPTO_PLATFORM_FEE=0.005
 */
class MockCryptoService implements CryptoProviderInterface
{
    use LogsIntegrationCalls;

    private float $usdNgnRate;

    private float $buySpread;

    private float $sellSpread;

    private float $commission;

    /**
     * @var array<string, array{usd: float, change_24h: float}>
     */
    private const MOCK_PRICES = [
        'BTC' => ['usd' => 45000.00, 'change_24h' => 2.34],
        'ETH' => ['usd' => 2500.00, 'change_24h' => 1.82],
        'USDT' => ['usd' => 1.00, 'change_24h' => 0.01],
        'USDC' => ['usd' => 1.00, 'change_24h' => 0.00],
        'BNB' => ['usd' => 360.00, 'change_24h' => -0.75],
        'SOL' => ['usd' => 112.50, 'change_24h' => 4.15],
        'TRX' => ['usd' => 0.125, 'change_24h' => 0.90],
        'LTC' => ['usd' => 74.20, 'change_24h' => -0.40],
    ];

    public function __construct()
    {
        $this->usdNgnRate = (float) config('integrations.crypto.usd_ngn_rate', 1600.00);
        $this->buySpread = (float) config('integrations.crypto.buy_spread', 0.015);
        $this->sellSpread = (float) config('integrations.crypto.sell_spread', 0.015);
        $this->commission = (float) config('integrations.crypto.platform_commission', 0.005);
    }

    /**
     * Return realistic mock crypto asset prices in USD and NGN.
     *
     * @param  string[] $symbols
     * @return array<string, array{usd: float, ngn: float, usd_buy: float, usd_sell: float, ngn_buy: float, ngn_sell: float, change_24h: float, usd_ngn_rate: float, source: string}>
     */
    public function getAssetPrices(array $symbols): array
    {
        $list = $symbols !== [] ? $symbols : ['BTC', 'ETH', 'USDT'];
        $rates = [];
        $now = now()->toIso8601String();

        foreach ($list as $rawSymbol) {
            $symbol = strtoupper(trim($rawSymbol));
            $base = self::MOCK_PRICES[$symbol] ?? ['usd' => 1.00, 'change_24h' => 0.0];
            $usd = (float) $base['usd'];
            $usdBuy = round($usd * (1 + $this->buySpread + $this->commission), 6);
            $usdSell = round($usd * (1 - $this->sellSpread - $this->commission), 6);

            $rates[$symbol] = [
                'usd' => $usd,
                'ngn' => round($usd * $this->usdNgnRate, 2),
                'usd_buy' => $usdBuy,
                'usd_sell' => $usdSell,
                'ngn_buy' => round($usdBuy * $this->usdNgnRate, 2),
                'ngn_sell' => round($usdSell * $this->usdNgnRate, 2),
                'change_24h' => (float) $base['change_24h'],
                'usd_ngn_rate' => $this->usdNgnRate,
                'updated_at' => $now,
                'source' => 'mock',
            ];
        }

        $this->logApiCall('mock_crypto', 'GET', '/mock/crypto/prices', ['symbols' => $list], 200, ['count' => count($rates)]);

        return $rates;
    }

    /**
     * Generate a deterministic mock deposit address for a user.
     *
     * @return array{address: string, symbol: string, network: string, memo: ?string, qr_code: string, provider: string, sandbox: bool}
     */
    public function getDepositAddress(string $symbol, string $network, string $userId): array
    {
        $upperSymbol = strtoupper(trim($symbol));
        $upperNetwork = strtoupper(trim($network));
        $hash = hash('sha256', "mock:{$userId}:{$upperSymbol}:{$upperNetwork}");

        $address = match (true) {
            $upperSymbol === 'BTC' || $upperNetwork === 'BITCOIN' => 'tb1q' . substr($hash, 0, 38),
            $upperNetwork === 'TRC20' || $upperSymbol === 'TRX' => 'T' . strtoupper(substr($hash, 0, 33)),
            default => '0x' . substr($hash, 0, 40),
        };

        $response = [
            'address' => $address,
            'symbol' => $upperSymbol,
            'network' => $upperNetwork,
            'memo' => null,
            'qr_code' => strtolower($upperSymbol) . ':' . $address,
            'provider' => 'mock',
            'sandbox' => true,
        ];

        $this->logApiCall('mock_crypto', 'POST', '/mock/crypto/deposit-address', ['symbol' => $upperSymbol, 'network' => $upperNetwork, 'user_id' => $userId], 200, $response);

        return $response;
    }

    /**
     * Simulate an outbound crypto withdrawal and generate a mock transaction hash.
     *
     * @param  array{symbol: string, network: string, amount: float, address: string, memo?: ?string, reference?: string, user_id?: string} $data
     * @return array{withdrawal_id: string, status: string, txhash: string, fee: float, provider: string, sandbox: bool}
     */
    public function initiateWithdrawal(array $data): array
    {
        $symbol = strtoupper((string) ($data['symbol'] ?? 'USDT'));
        $network = strtoupper((string) ($data['network'] ?? 'TRC20'));
        $withdrawalId = 'MOCK_CWDR_' . strtoupper(Str::random(10));
        $txhash = '0xmock' . substr(hash('sha256', $withdrawalId . microtime(true)), 0, 60);

        $fee = match ($symbol) {
            'BTC' => 0.0001,
            'ETH' => 0.002,
            'USDT', 'USDC' => $network === 'TRC20' ? 1.0 : 4.0,
            default => 0.001,
        };

        $record = [
            'withdrawal_id' => $withdrawalId,
            'status' => 'confirmed',
            'txhash' => $txhash,
            'fee' => $fee,
            'amount' => (float) ($data['amount'] ?? 0),
            'symbol' => $symbol,
            'network' => $network,
            'confirmations' => 12,
            'provider' => 'mock',
            'sandbox' => true,
        ];

        Cache::put("afripay:mock_crypto:tx:{$txhash}", $record, now()->addHours(24));
        $this->logApiCall('mock_crypto', 'POST', '/mock/crypto/withdrawals', $data, 200, $record);

        return $record;
    }

    /**
     * Simulate checking a blockchain transaction status.
     *
     * @return array{status: string, confirmations: int, amount: ?float, symbol: ?string, txhash: string, provider: string}
     */
    public function getTransactionStatus(string $txhash): array
    {
        $cached = Cache::get("afripay:mock_crypto:tx:{$txhash}");

        return [
            'status' => is_array($cached) ? (string) ($cached['status'] ?? 'confirmed') : 'confirmed',
            'confirmations' => is_array($cached) ? (int) ($cached['confirmations'] ?? 12) : 12,
            'amount' => is_array($cached) && isset($cached['amount']) ? (float) $cached['amount'] : null,
            'symbol' => is_array($cached) ? ($cached['symbol'] ?? null) : null,
            'txhash' => $txhash,
            'provider' => 'mock',
        ];
    }
}
