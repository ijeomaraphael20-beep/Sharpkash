<?php

namespace App\Contracts;

/**
 * CryptoProviderInterface
 *
 * Contract for cryptocurrency provider adapters (rates, custody, withdrawal).
 * Implementations: CryptoRateService, MockCryptoService
 *
 * Required ENV vars:
 *   CRYPTO_PROVIDER=live|mock
 *   COINGECKO_API_URL=https://api.coingecko.com/api/v3
 *   CRYPTO_BUY_SPREAD=0.015
 *   CRYPTO_SELL_SPREAD=0.015
 *   CRYPTO_PLATFORM_FEE=0.005
 *   USD_NGN_RATE=1600
 */
interface CryptoProviderInterface
{
    /**
     * Get current market prices for the given cryptocurrency symbols.
     *
     * @param  string[] $symbols e.g. ['BTC', 'ETH', 'USDT']
     * @return array<string, array{usd: float, ngn: float, usd_buy: float, usd_sell: float, ngn_buy: float, ngn_sell: float, change_24h: float}>
     */
    public function getAssetPrices(array $symbols): array;

    /**
     * Get or generate a deposit address for a user.
     *
     * @return array{address: string, symbol: string, network: string, memo?: string, qr_code?: string}
     */
    public function getDepositAddress(string $symbol, string $network, string $userId): array;

    /**
     * Initiate a crypto withdrawal.
     *
     * @param  array{
     *     symbol: string,
     *     network: string,
     *     amount: float,
     *     address: string,
     *     memo?: string,
     *     reference: string,
     *     user_id: string
     * } $data
     * @return array{withdrawal_id: string, status: string, txhash?: string, fee: float}
     */
    public function initiateWithdrawal(array $data): array;

    /**
     * Get the status of a blockchain transaction.
     *
     * @return array{status: string, confirmations: int, amount?: float, symbol?: string}
     */
    public function getTransactionStatus(string $txhash): array;
}
