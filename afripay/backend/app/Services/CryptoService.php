<?php

namespace App\Services;

use App\Contracts\CryptoProviderInterface;
use App\Models\CryptoAsset;
use App\Models\CryptoDeposit;
use App\Models\CryptoOrder;
use App\Models\CryptoRate;
use App\Models\CryptoWithdrawal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class CryptoService
{
    private const SCALE = 8;

    public function __construct(
        protected readonly CryptoProviderInterface $cryptoProvider,
        protected readonly WalletService $walletService,
        protected readonly TransactionService $transactionService,
        protected readonly LedgerService $ledgerService
    ) {}

    public function getRate(string $symbol): array
    {
        $sym   = strtoupper($symbol);
        $asset = CryptoAsset::where('symbol', $sym)->where('is_active', true)->first();

        // Try live/cached provider rates first
        $prices = $this->cryptoProvider->getAssetPrices([$sym]);
        if (isset($prices[$sym])) {
            $p = $prices[$sym];
            if ($asset) {
                CryptoRate::create([
                    'asset_id'          => $asset->id,
                    'buy_rate'          => $this->ledgerService->normalizeAmount($p['ngn_buy'] ?? $p['ngn']),
                    'sell_rate'         => $this->ledgerService->normalizeAmount($p['ngn_sell'] ?? $p['ngn']),
                    'market_rate'       => $this->ledgerService->normalizeAmount($p['ngn']),
                    'spread_percentage' => config('fintech.fees.crypto_buy_pct', 1.0),
                    'quote_currency'    => 'NGN',
                    'source'            => config('fintech.crypto.provider', 'sandbox'),
                    'is_active'         => true,
                    'expires_at'        => now()->addSeconds(config('fintech.crypto.rate_refresh_seconds', 60)),
                ]);
            }

            return [
                'symbol'     => $sym,
                'usd'        => (string) $this->ledgerService->normalizeAmount($p['usd']),
                'ngn'        => (string) $this->ledgerService->normalizeAmount($p['ngn']),
                'buy_rate'   => (string) $this->ledgerService->normalizeAmount($p['ngn_buy'] ?? $p['ngn']),
                'sell_rate'  => (string) $this->ledgerService->normalizeAmount($p['ngn_sell'] ?? $p['ngn']),
                'change_24h' => $p['change_24h'] ?? 0,
                'expires_at' => now()->addSeconds(60)->toIso8601String(),
            ];
        }

        // Fallback to DB latest rate
        $latest = $asset?->latestRate;
        if ($latest) {
            return [
                'symbol'     => $sym,
                'ngn'        => (string) $latest->market_rate,
                'buy_rate'   => (string) $latest->buy_rate,
                'sell_rate'  => (string) $latest->sell_rate,
                'expires_at' => $latest->expires_at?->toIso8601String(),
            ];
        }

        throw new RuntimeException("Unable to fetch market rate for {$sym}.");
    }

    public function getAllRates(): array
    {
        $assets  = CryptoAsset::where('is_active', true)->get();
        $symbols = $assets->pluck('symbol')->all();
        if (empty($symbols)) {
            $symbols = ['BTC', 'ETH', 'USDT'];
        }

        return $this->cryptoProvider->getAssetPrices($symbols);
    }

    /**
     * Buy cryptocurrency using user's NGN wallet atomically.
     */
    public function buy(User $user, string $symbol, string $fiatAmount, string $idempotencyKey, string $fiatCurrency = 'NGN'): CryptoOrder
    {
        $existing = CryptoOrder::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing->load('asset', 'transaction');
        }

        $sym   = strtoupper($symbol);
        $fiat  = strtoupper($fiatCurrency);
        $asset = CryptoAsset::where('symbol', $sym)->where('is_active', true)->where('is_tradeable', true)->firstOrFail();

        $ngnAmount = $this->ledgerService->normalizeAmount($fiatAmount);
        if (bccomp($ngnAmount, '0', self::SCALE) <= 0) {
            throw new InvalidArgumentException('Buy amount must be positive.');
        }

        $rateInfo     = $this->getRate($sym);
        $buyRate      = $this->ledgerService->normalizeAmount($rateInfo['buy_rate']);
        $feePct       = (string) config('fintech.fees.crypto_buy_pct', 1.0);
        $fee          = bcdiv(bcmul($ngnAmount, $feePct, self::SCALE), '100', self::SCALE);
        $cryptoAmount = bcdiv($ngnAmount, $buyRate, self::SCALE);

        if (bccomp((string) $asset->min_buy, '0', self::SCALE) > 0 && bccomp($cryptoAmount, (string) $asset->min_buy, self::SCALE) < 0) {
            throw new InvalidArgumentException("Minimum buy amount for {$sym} is {$asset->min_buy}.");
        }

        $fiatWallet   = $this->walletService->getOrCreateWallet($user, $fiat);
        $cryptoWallet = $this->walletService->getOrCreateWallet($user, $sym);

        return DB::transaction(function () use ($user, $asset, $sym, $fiat, $ngnAmount, $fee, $cryptoAmount, $buyRate, $fiatWallet, $cryptoWallet, $idempotencyKey) {
            $reference = 'CRB-' . strtoupper(Str::random(12));

            $tx = $this->transactionService->create([
                'user_id'         => $user->id,
                'type'            => 'crypto_buy',
                'status'          => 'processing',
                'amount'          => $ngnAmount,
                'fee'             => $fee,
                'net_amount'      => $ngnAmount,
                'currency_code'   => $fiat,
                'description'     => "Buy {$cryptoAmount} {$sym}",
                'reference'       => $reference,
                'idempotency_key' => $idempotencyKey,
                'from_wallet_id'  => $fiatWallet->id,
                'to_wallet_id'    => $cryptoWallet->id,
                'metadata'        => [
                    'asset'         => $sym,
                    'amount_crypto' => $cryptoAmount,
                    'rate'          => $buyRate,
                ],
            ]);

            // 1. Debit user's NGN wallet + platform fee
            $this->walletService->debitWallet(
                $fiatWallet,
                $ngnAmount,
                $fee,
                $tx,
                "AST-CRYP-{$fiat}",
                "Crypto Liquidity Pool ({$fiat})",
                "Crypto buy {$reference}"
            );

            // 2. Credit user's crypto wallet from crypto liquidity pool
            $this->walletService->creditWallet(
                $cryptoWallet,
                $cryptoAmount,
                $tx,
                "AST-CRYP-{$sym}",
                "Crypto Liquidity Pool ({$sym})",
                "Crypto credit {$reference}"
            );

            $order = CryptoOrder::create([
                'uuid'            => (string) Str::uuid(),
                'user_id'         => $user->id,
                'asset_id'        => $asset->id,
                'type'            => 'buy',
                'status'          => 'completed',
                'amount_crypto'   => $cryptoAmount,
                'amount_ngn'      => $ngnAmount,
                'rate_used'       => $buyRate,
                'fee'             => $fee,
                'transaction_id'  => $tx->id,
                'idempotency_key' => $idempotencyKey,
                'completed_at'    => now(),
            ]);

            $this->transactionService->complete($tx);

            return $order->load('asset', 'transaction');
        });
    }

    /**
     * Sell cryptocurrency from user's crypto wallet into NGN wallet atomically.
     */
    public function sell(User $user, string $symbol, string $cryptoAmountInput, string $idempotencyKey, string $fiatCurrency = 'NGN'): CryptoOrder
    {
        $existing = CryptoOrder::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing->load('asset', 'transaction');
        }

        $sym          = strtoupper($symbol);
        $fiat         = strtoupper($fiatCurrency);
        $asset        = CryptoAsset::where('symbol', $sym)->where('is_active', true)->where('is_tradeable', true)->firstOrFail();
        $cryptoAmount = $this->ledgerService->normalizeAmount($cryptoAmountInput);

        if (bccomp($cryptoAmount, '0', self::SCALE) <= 0) {
            throw new InvalidArgumentException('Sell amount must be positive.');
        }

        if (bccomp((string) $asset->min_sell, '0', self::SCALE) > 0 && bccomp($cryptoAmount, (string) $asset->min_sell, self::SCALE) < 0) {
            throw new InvalidArgumentException("Minimum sell amount for {$sym} is {$asset->min_sell}.");
        }

        $rateInfo   = $this->getRate($sym);
        $sellRate   = $this->ledgerService->normalizeAmount($rateInfo['sell_rate']);
        $grossFiat  = bcmul($cryptoAmount, $sellRate, self::SCALE);
        $feePct     = (string) config('fintech.fees.crypto_sell_pct', 1.0);
        $fee        = bcdiv(bcmul($grossFiat, $feePct, self::SCALE), '100', self::SCALE);
        $netFiat    = bcsub($grossFiat, $fee, self::SCALE);

        $cryptoWallet = $this->walletService->getOrCreateWallet($user, $sym);
        $fiatWallet   = $this->walletService->getOrCreateWallet($user, $fiat);

        return DB::transaction(function () use ($user, $asset, $sym, $fiat, $cryptoAmount, $grossFiat, $fee, $netFiat, $sellRate, $cryptoWallet, $fiatWallet, $idempotencyKey) {
            $reference = 'CRS-' . strtoupper(Str::random(12));

            $tx = $this->transactionService->create([
                'user_id'         => $user->id,
                'type'            => 'crypto_sell',
                'status'          => 'processing',
                'amount'          => $grossFiat,
                'fee'             => $fee,
                'net_amount'      => $netFiat,
                'currency_code'   => $fiat,
                'description'     => "Sell {$cryptoAmount} {$sym}",
                'reference'       => $reference,
                'idempotency_key' => $idempotencyKey,
                'from_wallet_id'  => $cryptoWallet->id,
                'to_wallet_id'    => $fiatWallet->id,
                'metadata'        => [
                    'asset'         => $sym,
                    'amount_crypto' => $cryptoAmount,
                    'rate'          => $sellRate,
                ],
            ]);

            // 1. Debit user's crypto wallet
            $this->walletService->debitWallet(
                $cryptoWallet,
                $cryptoAmount,
                '0',
                $tx,
                "AST-CRYP-{$sym}",
                "Crypto Liquidity Pool ({$sym})",
                "Crypto sell {$reference}"
            );

            // 2. Credit user's NGN wallet with net fiat proceeds
            $this->walletService->creditWallet(
                $fiatWallet,
                $netFiat,
                $tx,
                "AST-CRYP-{$fiat}",
                "Crypto Liquidity Pool ({$fiat})",
                "Crypto sell proceeds {$reference}"
            );

            $order = CryptoOrder::create([
                'uuid'            => (string) Str::uuid(),
                'user_id'         => $user->id,
                'asset_id'        => $asset->id,
                'type'            => 'sell',
                'status'          => 'completed',
                'amount_crypto'   => $cryptoAmount,
                'amount_ngn'      => $netFiat,
                'rate_used'       => $sellRate,
                'fee'             => $fee,
                'transaction_id'  => $tx->id,
                'idempotency_key' => $idempotencyKey,
                'completed_at'    => now(),
            ]);

            $this->transactionService->complete($tx);

            return $order->load('asset', 'transaction');
        });
    }

    /**
     * Get or generate a unique crypto deposit address for a user/asset/network.
     */
    public function getDepositAddress(User $user, string $symbol, string $network = 'TRC20'): array
    {
        $sym   = strtoupper($symbol);
        $net   = strtoupper($network);
        $asset = CryptoAsset::where('symbol', $sym)->where('is_active', true)->firstOrFail();

        if (!$asset->is_deposit_enabled) {
            throw new RuntimeException("Deposits are currently disabled for {$sym}.");
        }

        $wallet   = $this->walletService->getOrCreateWallet($user, $sym);
        $existing = CryptoDeposit::where('user_id', $user->id)
            ->where('asset_id', $asset->id)
            ->where('network', $net)
            ->where('status', 'pending')
            ->latest()
            ->first();

        if ($existing) {
            return [
                'address' => $existing->address,
                'symbol'  => $sym,
                'network' => $net,
            ];
        }

        $addressData = $this->cryptoProvider->getDepositAddress($sym, $net, (string) $user->id);

        CryptoDeposit::create([
            'uuid'                   => (string) Str::uuid(),
            'user_id'                => $user->id,
            'asset_id'               => $asset->id,
            'wallet_id'              => $wallet->id,
            'network'                => $net,
            'address'                => $addressData['address'],
            'amount'                 => '0.00000000',
            'status'                 => 'pending',
            'confirmations'          => 0,
            'required_confirmations' => 1,
        ]);

        return $addressData;
    }

    /**
     * Initiate an external crypto withdrawal from user's crypto wallet.
     */
    public function withdraw(User $user, string $symbol, string $amountInput, string $toAddress, string $network, string $idempotencyKey): CryptoWithdrawal
    {
        $sym   = strtoupper($symbol);
        $net   = strtoupper($network);
        $asset = CryptoAsset::where('symbol', $sym)->where('is_active', true)->firstOrFail();

        if (!$asset->is_withdrawal_enabled) {
            throw new RuntimeException("Withdrawals are currently disabled for {$sym}.");
        }

        $amount = $this->ledgerService->normalizeAmount($amountInput);
        $fee    = $this->ledgerService->normalizeAmount((string) $asset->withdrawal_fee);

        if (bccomp($amount, (string) $asset->min_withdrawal, self::SCALE) < 0) {
            throw new InvalidArgumentException("Minimum withdrawal for {$sym} is {$asset->min_withdrawal}.");
        }

        $wallet    = $this->walletService->getOrCreateWallet($user, $sym);
        $reference = 'CRW-' . strtoupper(Str::random(12));

        [$tx, $withdrawal] = DB::transaction(function () use ($user, $asset, $wallet, $sym, $net, $toAddress, $amount, $fee, $reference, $idempotencyKey) {
            $tx = $this->transactionService->create([
                'user_id'         => $user->id,
                'type'            => 'withdrawal',
                'status'          => 'processing',
                'amount'          => $amount,
                'fee'             => $fee,
                'net_amount'      => $amount,
                'currency_code'   => $sym,
                'description'     => "Crypto withdrawal {$amount} {$sym} to {$toAddress}",
                'reference'       => $reference,
                'idempotency_key' => $idempotencyKey,
                'from_wallet_id'  => $wallet->id,
                'metadata'        => ['network' => $net, 'to_address' => $toAddress],
            ]);

            $this->walletService->debitWallet(
                $wallet,
                $amount,
                $fee,
                $tx,
                "AST-CRYP-{$sym}",
                "Crypto Custody Account ({$sym})",
                "Crypto withdrawal {$reference}"
            );

            $withdrawal = CryptoWithdrawal::create([
                'uuid'           => (string) Str::uuid(),
                'user_id'        => $user->id,
                'asset_id'       => $asset->id,
                'wallet_id'      => $wallet->id,
                'network'        => $net,
                'to_address'     => $toAddress,
                'amount'         => $amount,
                'fee'            => $fee,
                'status'         => 'processing',
                'transaction_id' => $tx->id,
            ]);

            return [$tx, $withdrawal];
        });

        try {
            $res = $this->cryptoProvider->initiateWithdrawal([
                'symbol'    => $sym,
                'network'   => $net,
                'amount'    => (float) $amount,
                'address'   => $toAddress,
                'reference' => $reference,
                'user_id'   => (string) $user->id,
            ]);

            $withdrawal->blockchain_txhash = $res['txhash'] ?? null;
            $withdrawal->status            = ($res['status'] ?? '') === 'completed' ? 'completed' : 'processing';
            $withdrawal->save();

            if ($withdrawal->status === 'completed') {
                $this->transactionService->complete($tx, $res['withdrawal_id'] ?? $reference, $res);
            }

            return $withdrawal->load('asset', 'transaction');
        } catch (\Throwable $e) {
            $tx->status = 'completed';
            $tx->save();
            $this->transactionService->reverse($tx, 'Crypto withdrawal failed: ' . $e->getMessage());
            $this->transactionService->fail($tx, $e->getMessage());

            $withdrawal->status = 'failed';
            $withdrawal->save();

            throw new RuntimeException('Crypto withdrawal failed and balance was refunded: ' . $e->getMessage(), 0, $e);
        }
    }

    public function settleOrder(CryptoOrder $order): CryptoOrder
    {
        if ($order->status === 'completed') {
            return $order;
        }

        $order->status       = 'completed';
        $order->completed_at = now();
        $order->save();

        if ($order->transaction && $order->transaction->status !== 'completed') {
            $this->transactionService->complete($order->transaction);
        }

        return $order->fresh(['asset', 'transaction']);
    }
}
