<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CryptoAssetsSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $assets = [
            [
                'name' => 'Bitcoin',
                'symbol' => 'BTC',
                'network_name' => 'Bitcoin',
                'contract_address' => null,
                'decimals' => 8,
                'logo_url' => '/images/crypto/btc.svg',
                'is_active' => true,
                'is_tradeable' => true,
                'is_deposit_enabled' => true,
                'is_withdrawal_enabled' => true,
                'min_buy' => '0.00010000',
                'max_buy' => '5.00000000',
                'min_sell' => '0.00010000',
                'max_sell' => '5.00000000',
                'min_deposit' => '0.00010000',
                'min_withdrawal' => '0.00050000',
                'withdrawal_fee' => '0.00015000',
                'rate' => [
                    'market_rate' => '144000000.00000000',
                    'buy_rate' => '146160000.00000000',
                    'sell_rate' => '141840000.00000000',
                    'spread_percentage' => '1.5000',
                ],
            ],
            [
                'name' => 'Ethereum',
                'symbol' => 'ETH',
                'network_name' => 'ERC-20',
                'contract_address' => null,
                'decimals' => 8,
                'logo_url' => '/images/crypto/eth.svg',
                'is_active' => true,
                'is_tradeable' => true,
                'is_deposit_enabled' => true,
                'is_withdrawal_enabled' => true,
                'min_buy' => '0.00100000',
                'max_buy' => '50.00000000',
                'min_sell' => '0.00100000',
                'max_sell' => '50.00000000',
                'min_deposit' => '0.00100000',
                'min_withdrawal' => '0.00500000',
                'withdrawal_fee' => '0.00200000',
                'rate' => [
                    'market_rate' => '5120000.00000000',
                    'buy_rate' => '5196800.00000000',
                    'sell_rate' => '5043200.00000000',
                    'spread_percentage' => '1.5000',
                ],
            ],
            [
                'name' => 'Tether USD',
                'symbol' => 'USDT',
                'network_name' => 'TRC-20',
                'contract_address' => 'TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t',
                'decimals' => 6,
                'logo_url' => '/images/crypto/usdt.svg',
                'is_active' => true,
                'is_tradeable' => true,
                'is_deposit_enabled' => true,
                'is_withdrawal_enabled' => true,
                'min_buy' => '5.00000000',
                'max_buy' => '50000.00000000',
                'min_sell' => '5.00000000',
                'max_sell' => '50000.00000000',
                'min_deposit' => '5.00000000',
                'min_withdrawal' => '10.00000000',
                'withdrawal_fee' => '1.00000000',
                'rate' => [
                    'market_rate' => '1605.00000000',
                    'buy_rate' => '1621.05000000',
                    'sell_rate' => '1588.95000000',
                    'spread_percentage' => '1.0000',
                ],
            ],
            [
                'name' => 'USD Coin',
                'symbol' => 'USDC',
                'network_name' => 'ERC-20',
                'contract_address' => '0xA0b86991c6218b36c1d19D4a2e9Eb0cE3606eB48',
                'decimals' => 6,
                'logo_url' => '/images/crypto/usdc.svg',
                'is_active' => true,
                'is_tradeable' => true,
                'is_deposit_enabled' => true,
                'is_withdrawal_enabled' => true,
                'min_buy' => '5.00000000',
                'max_buy' => '50000.00000000',
                'min_sell' => '5.00000000',
                'max_sell' => '50000.00000000',
                'min_deposit' => '5.00000000',
                'min_withdrawal' => '10.00000000',
                'withdrawal_fee' => '2.50000000',
                'rate' => [
                    'market_rate' => '1604.00000000',
                    'buy_rate' => '1620.04000000',
                    'sell_rate' => '1587.96000000',
                    'spread_percentage' => '1.0000',
                ],
            ],
            [
                'name' => 'Solana',
                'symbol' => 'SOL',
                'network_name' => 'Solana',
                'contract_address' => null,
                'decimals' => 8,
                'logo_url' => '/images/crypto/sol.svg',
                'is_active' => true,
                'is_tradeable' => true,
                'is_deposit_enabled' => true,
                'is_withdrawal_enabled' => true,
                'min_buy' => '0.05000000',
                'max_buy' => '500.00000000',
                'min_sell' => '0.05000000',
                'max_sell' => '500.00000000',
                'min_deposit' => '0.05000000',
                'min_withdrawal' => '0.10000000',
                'withdrawal_fee' => '0.01000000',
                'rate' => [
                    'market_rate' => '288000.00000000',
                    'buy_rate' => '292320.00000000',
                    'sell_rate' => '283680.00000000',
                    'spread_percentage' => '1.5000',
                ],
            ],
        ];

        foreach ($assets as $item) {
            $rateData = $item['rate'];
            unset($item['rate']);

            DB::table('crypto_assets')->updateOrInsert(
                ['symbol' => $item['symbol']],
                array_merge($item, ['created_at' => $now, 'updated_at' => $now])
            );

            $assetId = DB::table('crypto_assets')->where('symbol', $item['symbol'])->value('id');

            if ($assetId) {
                DB::table('crypto_rates')->updateOrInsert(
                    ['asset_id' => $assetId, 'quote_currency' => 'NGN', 'is_active' => true],
                    array_merge($rateData, [
                        'asset_id' => $assetId,
                        'quote_currency' => 'NGN',
                        'source' => 'sandbox_seed',
                        'is_active' => true,
                        'expires_at' => $now->copy()->addHours(24),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])
                );
            }
        }
    }
}
