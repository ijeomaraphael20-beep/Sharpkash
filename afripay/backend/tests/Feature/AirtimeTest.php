<?php

namespace Tests\Feature;

use App\Contracts\VtuProviderInterface;
use App\Rules\ValidNigerianPhone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class AirtimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_airtime_purchase_deducts_from_wallet(): void
    {
        $user   = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 10000.00, 'NGN');

        Sanctum::actingAs($user);

        $response = $this->withHeaders($this->idempotencyHeaders())
            ->postJson('/api/v1/airtime/purchase', [
                'wallet_id' => $seeded['wallet_id'],
                'network'   => 'mtn',
                'provider'  => 'mtn',
                'phone'     => '08031234567',
                'amount'    => 1000.00,
            ]);

        $this->assertTrue(in_array($response->getStatusCode(), [200, 201], true));

        if ($seeded['ledger_account_id'] && Schema::hasTable('ledger_entries')) {
            $typeCol = Schema::hasColumn('ledger_entries', 'entry_type') ? 'entry_type' : 'type';
            $debits = (float) DB::table('ledger_entries')
                ->where('ledger_account_id', $seeded['ledger_account_id'])
                ->where($typeCol, 'debit')
                ->sum('amount');

            $this->assertGreaterThanOrEqual(1000.00, $debits);
        }
    }

    public function test_failed_provider_response_triggers_refund(): void
    {
        $user   = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 10000.00, 'NGN');

        // Mock VTU provider to simulate upstream failure
        $mockVtu = Mockery::mock(VtuProviderInterface::class);
        $mockVtu->shouldReceive('purchaseAirtime')
            ->andReturn([
                'success' => false,
                'status'  => 'failed',
                'message' => 'Upstream telecom provider timeout',
            ]);
        $this->app->instance(VtuProviderInterface::class, $mockVtu);

        Sanctum::actingAs($user);

        $response = $this->withHeaders($this->idempotencyHeaders())
            ->postJson('/api/v1/airtime/purchase', [
                'wallet_id' => $seeded['wallet_id'],
                'network'   => 'mtn',
                'provider'  => 'mtn',
                'phone'     => '08031234567',
                'amount'    => 2000.00,
            ]);

        $this->assertTrue($response->getStatusCode() >= 400);

        // Balance must remain 10,000 after refund/rollback
        if ($seeded['ledger_account_id'] && Schema::hasTable('ledger_entries')) {
            $typeCol = Schema::hasColumn('ledger_entries', 'entry_type') ? 'entry_type' : 'type';
            $credits = (float) DB::table('ledger_entries')
                ->where('ledger_account_id', $seeded['ledger_account_id'])
                ->where($typeCol, 'credit')
                ->sum('amount');
            $debits = (float) DB::table('ledger_entries')
                ->where('ledger_account_id', $seeded['ledger_account_id'])
                ->where($typeCol, 'debit')
                ->sum('amount');

            $this->assertEquals(10000.00, $credits - $debits);
        }
    }

    public function test_phone_number_validation_rejects_invalid_formats(): void
    {
        $invalidNumbers = ['12345', '01001234567', 'abcdefghijk', '+12025550123', '080312345'];
        foreach ($invalidNumbers as $number) {
            $validator = Validator::make(['phone' => $number], ['phone' => [new ValidNigerianPhone()]]);
            $this->assertTrue($validator->fails(), "Expected '{$number}' to fail Nigerian phone validation.");
        }

        $validNumbers = ['08031234567', '+2348031234567', '08021234567', '08051234567', '08091234567'];
        foreach ($validNumbers as $number) {
            $validator = Validator::make(['phone' => $number], ['phone' => [new ValidNigerianPhone()]]);
            $this->assertFalse($validator->fails(), "Expected '{$number}' to pass Nigerian phone validation.");
        }

        $user   = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 10000.00, 'NGN');

        Sanctum::actingAs($user);

        $response = $this->withHeaders($this->idempotencyHeaders())
            ->postJson('/api/v1/airtime/purchase', [
                'wallet_id' => $seeded['wallet_id'],
                'network'   => 'mtn',
                'phone'     => '12345-invalid',
                'amount'    => 500.00,
            ]);

        $response->assertStatus(422);
    }

    public function test_duplicate_purchase_with_same_idempotency_key_returns_original(): void
    {
        $user   = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 10000.00, 'NGN');

        Sanctum::actingAs($user);

        $key = 'airtime-idem-' . Str::uuid();
        $payload = [
            'wallet_id' => $seeded['wallet_id'],
            'network'   => 'airtel',
            'provider'  => 'airtel',
            'phone'     => '08021234567',
            'amount'    => 500.00,
        ];

        $first  = $this->withHeaders($this->idempotencyHeaders($key))->postJson('/api/v1/airtime/purchase', $payload);
        $second = $this->withHeaders($this->idempotencyHeaders($key))->postJson('/api/v1/airtime/purchase', $payload);

        $this->assertSame($first->getStatusCode(), $second->getStatusCode());
        $second->assertHeader('X-Idempotency-Replayed', 'true');
    }
}
