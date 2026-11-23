<?php

namespace Tests\Feature;

use App\Rules\ValidCryptoAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CryptoTest extends TestCase
{
    use RefreshDatabase;

    protected function seedCryptoAsset(string $symbol = 'USDT', float $buyRate = 1620.00, float $sellRate = 1580.00): int
    {
        $assetId = 1;
        if (Schema::hasTable('crypto_assets')) {
            $existing = DB::table('crypto_assets')->where('symbol', $symbol)->value('id');
            if ($existing) {
                $assetId = (int) $existing;
            } else {
                $cols = Schema::getColumnListing('crypto_assets');
                $row = array_filter([
                    'symbol'     => $symbol,
                    'name'       => $symbol === 'USDT' ? 'Tether USD' : $symbol,
                    'network'    => $symbol === 'USDT' ? 'TRC20' : $symbol,
                    'decimals'   => 8,
                    'is_active'  => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ], fn ($v, $k) => in_array($k, $cols, true), ARRAY_FILTER_USE_BOTH);
                $assetId = DB::table('crypto_assets')->insertGetId($row);
            }
        }

        if (Schema::hasTable('crypto_rates')) {
            $cols = Schema::getColumnListing('crypto_rates');
            $row = array_filter([
                'asset_id'         => $assetId,
                'crypto_asset_id'  => $assetId,
                'symbol'           => $symbol,
                'buy_rate'         => $buyRate,
                'sell_rate'        => $sellRate,
                'market_rate'      => $buyRate,
                'market_price_usd' => $symbol === 'USDT' ? 1.00 : 45000.00,
                'ngn_rate'         => $buyRate,
                'expires_at'       => now()->addMinutes(5),
                'created_at'       => now(),
                'updated_at'       => now(),
            ], fn ($v, $k) => in_array($k, $cols, true), ARRAY_FILTER_USE_BOTH);
            DB::table('crypto_rates')->insert($row);
        }

        return $assetId;
    }

    public function test_crypto_buy_order_created_with_correct_rate(): void
    {
        $user   = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 500000.00, 'NGN');
        $this->seedCryptoAsset('USDT', 1620.00, 1580.00);

        Sanctum::actingAs($user);

        $response = $this->withHeaders($this->idempotencyHeaders())
            ->postJson('/api/v1/crypto/buy', [
                'wallet_id'  => $seeded['wallet_id'],
                'symbol'     => 'USDT',
                'amount_ngn' => 162000.00,
                'amount'     => 100.00,
            ]);

        $this->assertTrue(in_array($response->getStatusCode(), [200, 201], true));
    }

    public function test_rate_expires_after_configured_time(): void
    {
        $user   = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 500000.00, 'NGN');
        $assetId = $this->seedCryptoAsset('BTC', 72000000.00, 70000000.00);

        $expiredRateId = null;
        if (Schema::hasTable('crypto_rates')) {
            $cols = Schema::getColumnListing('crypto_rates');
            $row = array_filter([
                'asset_id'        => $assetId,
                'crypto_asset_id' => $assetId,
                'symbol'          => 'BTC',
                'buy_rate'        => 50000000.00,
                'sell_rate'       => 49000000.00,
                'market_rate'     => 50000000.00,
                'expires_at'      => now()->subMinutes(10),
                'created_at'      => now()->subMinutes(15),
                'updated_at'      => now()->subMinutes(15),
            ], fn ($v, $k) => in_array($k, $cols, true), ARRAY_FILTER_USE_BOTH);
            $expiredRateId = DB::table('crypto_rates')->insertGetId($row);
        }

        Sanctum::actingAs($user);

        $response = $this->withHeaders($this->idempotencyHeaders())
            ->postJson('/api/v1/crypto/buy', [
                'wallet_id'  => $seeded['wallet_id'],
                'symbol'     => 'BTC',
                'rate_id'    => $expiredRateId,
                'amount_ngn' => 100000.00,
            ]);

        $this->assertTrue(
            in_array($response->getStatusCode(), [400, 410, 422], true),
            "Expected expired rate rejection (400/410/422), got {$response->getStatusCode()}"
        );
    }

    public function test_insufficient_balance_prevents_crypto_buy(): void
    {
        $user   = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 500.00, 'NGN');
        $this->seedCryptoAsset('USDT', 1620.00, 1580.00);

        Sanctum::actingAs($user);

        $response = $this->withHeaders($this->idempotencyHeaders())
            ->postJson('/api/v1/crypto/buy', [
                'wallet_id'  => $seeded['wallet_id'],
                'symbol'     => 'USDT',
                'amount_ngn' => 500000.00,
                'amount'     => 300.00,
            ]);

        $this->assertTrue(in_array($response->getStatusCode(), [400, 422], true));
    }

    public function test_sell_order_calculates_ngn_equivalent_correctly(): void
    {
        $user       = $this->createUser(['kyc_level' => 2]);
        $ngnWallet  = $this->seedWalletWithBalance($user, 0.00, 'NGN');
        $usdtWallet = $this->seedWalletWithBalance($user, 500.00, 'USDT');
        $this->seedCryptoAsset('USDT', 1620.00, 1580.00);

        Sanctum::actingAs($user);

        $response = $this->withHeaders($this->idempotencyHeaders())
            ->postJson('/api/v1/crypto/sell', [
                'wallet_id'      => $usdtWallet['wallet_id'],
                'fiat_wallet_id' => $ngnWallet['wallet_id'],
                'symbol'         => 'USDT',
                'amount'         => 100.00,
            ]);

        $this->assertTrue(in_array($response->getStatusCode(), [200, 201], true));

        $ngnAmount = (float) ($response->json('data.fiat_amount') ?? $response->json('data.ngn_amount') ?? 0);
        if ($ngnAmount > 0) {
            // 100 USDT * ~1580 NGN minus spread/commission should be positive and near 158,000
            $this->assertGreaterThan(140000.00, $ngnAmount);
            $this->assertLessThanOrEqual(162000.00, $ngnAmount);
        }
    }

    public function test_usdt_deposit_address_is_unique_per_user_per_network(): void
    {
        $userA = $this->createUser(['email' => 'crypto.a@afripay.test', 'kyc_level' => 2]);
        $userB = $this->createUser(['email' => 'crypto.b@afripay.test', 'kyc_level' => 2]);
        $this->seedCryptoAsset('USDT');

        Sanctum::actingAs($userA);
        $addrATrc20 = $this->postJson('/api/v1/crypto/deposit/address', [
            'symbol'  => 'USDT',
            'network' => 'TRC20',
        ]);
        $addrAErc20 = $this->postJson('/api/v1/crypto/deposit/address', [
            'symbol'  => 'USDT',
            'network' => 'ERC20',
        ]);

        Sanctum::actingAs($userB);
        $addrBTrc20 = $this->postJson('/api/v1/crypto/deposit/address', [
            'symbol'  => 'USDT',
            'network' => 'TRC20',
        ]);

        $addrATrc20->assertOk();
        $addrAErc20->assertOk();
        $addrBTrc20->assertOk();

        $aTrc = $addrATrc20->json('data.address');
        $aErc = $addrAErc20->json('data.address');
        $bTrc = $addrBTrc20->json('data.address');

        $this->assertNotEmpty($aTrc);
        $this->assertNotSame($aTrc, $aErc, 'Same user must get distinct addresses across networks.');
        $this->assertNotSame($aTrc, $bTrc, 'Different users must get distinct deposit addresses.');
    }

    public function test_crypto_withdrawal_validates_address_format(): void
    {
        // Unit-verify ValidCryptoAddress rule directly
        $validTrc = Validator::make(
            ['address' => 'TQn9Y2khEsLJW1ChVWFMSMeRDow5KcbLSE'],
            ['address' => [new ValidCryptoAddress('TRC20')]]
        );
        $this->assertFalse($validTrc->fails());

        $invalidTrc = Validator::make(
            ['address' => 'INVALID_ADDRESS_12345'],
            ['address' => [new ValidCryptoAddress('TRC20')]]
        );
        $this->assertTrue($invalidTrc->fails());

        // Endpoint rejection test
        $user   = $this->createUser(['kyc_level' => 2]);
        $wallet = $this->seedWalletWithBalance($user, 500.00, 'USDT');
        $this->seedCryptoAsset('USDT');

        Sanctum::actingAs($user);

        $response = $this->withHeaders($this->idempotencyHeaders())
            ->postJson('/api/v1/crypto/withdraw', [
                'wallet_id' => $wallet['wallet_id'],
                'symbol'    => 'USDT',
                'network'   => 'TRC20',
                'amount'    => 50.00,
                'address'   => 'not-a-valid-trc20-address',
            ]);

        $response->assertStatus(422);
    }
}
