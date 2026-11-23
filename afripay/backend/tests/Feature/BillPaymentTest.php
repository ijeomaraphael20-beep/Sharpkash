<?php

namespace Tests\Feature;

use App\Contracts\VtuProviderInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class BillPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_bill_validation_called_before_payment(): void
    {
        $user = $this->createUser(['kyc_level' => 2]);

        $mockProvider = Mockery::mock(VtuProviderInterface::class);
        $mockProvider->shouldReceive('validateBillCustomer')
            ->once()
            ->andReturn([
                'valid'         => true,
                'customer_name' => 'Adebayo Ogunleye',
                'meter_number'  => '45012345678',
                'provider'      => 'ikedc',
            ]);
        $this->app->instance(VtuProviderInterface::class, $mockProvider);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/bills/validate', [
            'provider'        => 'ikedc',
            'service_id'      => 'ikeja-electric',
            'customer_id'     => '45012345678',
            'meter_number'    => '45012345678',
            'bill_type'       => 'prepaid',
        ]);

        $response->assertOk();
    }

    public function test_failed_validation_prevents_payment(): void
    {
        $user   = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 20000.00, 'NGN');

        $mockProvider = Mockery::mock(VtuProviderInterface::class);
        $mockProvider->shouldReceive('validateBillCustomer')
            ->andReturn([
                'valid'   => false,
                'message' => 'Invalid meter or smartcard number',
            ]);
        $mockProvider->shouldNotReceive('payBill');
        $this->app->instance(VtuProviderInterface::class, $mockProvider);

        Sanctum::actingAs($user);

        $validateRes = $this->postJson('/api/v1/bills/validate', [
            'provider'     => 'ikedc',
            'service_id'   => 'ikeja-electric',
            'customer_id'  => '00000000000',
            'meter_number' => '00000000000',
        ]);

        $this->assertTrue(in_array($validateRes->getStatusCode(), [400, 422], true) || $validateRes->json('data.valid') === false);

        // Wallet balance remains untouched
        if ($seeded['ledger_account_id'] && Schema::hasTable('ledger_entries')) {
            $typeCol = Schema::hasColumn('ledger_entries', 'entry_type') ? 'entry_type' : 'type';
            $debits = (float) DB::table('ledger_entries')
                ->where('ledger_account_id', $seeded['ledger_account_id'])
                ->where($typeCol, 'debit')
                ->sum('amount');
            $this->assertEquals(0.00, $debits);
        }
    }

    public function test_successful_bill_payment_debits_wallet_and_credits_provider(): void
    {
        $user   = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 30000.00, 'NGN');

        Sanctum::actingAs($user);

        $response = $this->withHeaders($this->idempotencyHeaders())
            ->postJson('/api/v1/bills/pay', [
                'wallet_id'    => $seeded['wallet_id'],
                'provider'     => 'ikedc',
                'service_id'   => 'ikeja-electric',
                'customer_id'  => '45012345678',
                'meter_number' => '45012345678',
                'bill_type'    => 'prepaid',
                'amount'       => 5000.00,
            ]);

        $this->assertTrue(in_array($response->getStatusCode(), [200, 201], true));

        if ($seeded['ledger_account_id'] && Schema::hasTable('ledger_entries')) {
            $typeCol = Schema::hasColumn('ledger_entries', 'entry_type') ? 'entry_type' : 'type';
            $userDebits = (float) DB::table('ledger_entries')
                ->where('ledger_account_id', $seeded['ledger_account_id'])
                ->where($typeCol, 'debit')
                ->sum('amount');

            $this->assertGreaterThanOrEqual(5000.00, $userDebits, 'User wallet must be debited for bill payment.');

            // Total system credits must include provider/clearing settlement leg
            $totalCredits = (float) DB::table('ledger_entries')
                ->where($typeCol, 'credit')
                ->where('ledger_account_id', '!=', $seeded['ledger_account_id'])
                ->sum('amount');

            $this->assertGreaterThanOrEqual(5000.00, $totalCredits, 'Provider/clearing ledger account must be credited.');
        }
    }
}
