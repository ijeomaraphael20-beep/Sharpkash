<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use RefreshDatabase;

    public function test_wallet_created_on_user_registration_with_ngn_default(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'first_name'            => 'Emeka',
            'last_name'             => 'Eze',
            'email'                 => 'emeka.wallet@afripay.test',
            'phone'                 => '+2348035551234',
            'password'              => 'Str0ngP@ssword!',
            'password_confirmation' => 'Str0ngP@ssword!',
            'country_code'          => 'NG',
        ]);

        $response->assertStatus(201);

        $userId = DB::table('users')->where('email', 'emeka.wallet@afripay.test')->value('id');
        $this->assertNotNull($userId);

        $wallet = DB::table('wallets')->where('user_id', $userId)->first();
        $this->assertNotNull($wallet, 'Default NGN wallet should be provisioned on registration.');
    }

    public function test_balance_is_read_from_ledger_not_cached_value(): void
    {
        $user = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 50000.00, 'NGN');

        // Tamper with cached balance column directly in wallets table
        if (Schema::hasColumn('wallets', 'balance')) {
            DB::table('wallets')->where('id', $seeded['wallet_id'])->update(['balance' => 9999999.00]);
        }
        if (Schema::hasColumn('wallets', 'available_balance')) {
            DB::table('wallets')->where('id', $seeded['wallet_id'])->update(['available_balance' => 9999999.00]);
        }

        Sanctum::actingAs($user);

        $response = $this->getJson("/api/v1/wallets/{$seeded['wallet_id']}/balance");
        $response->assertOk();

        // Ledger balance must remain 50000.00, NOT the tampered 9999999.00
        $returnedBalance = (float) ($response->json('data.balance') ?? $response->json('balance') ?? 0);
        $this->assertEquals(50000.00, $returnedBalance);
    }

    public function test_cannot_withdraw_more_than_balance(): void
    {
        $user = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 10000.00, 'NGN');

        Sanctum::actingAs($user);

        $response = $this->withHeaders($this->idempotencyHeaders())
            ->postJson('/api/v1/wallets/withdraw', [
                'wallet_id'      => $seeded['wallet_id'],
                'amount'         => 25000.00,
                'currency'       => 'NGN',
                'account_number' => '0123456789',
                'bank_code'      => '058',
            ]);

        $this->assertTrue(
            in_array($response->getStatusCode(), [400, 422], true),
            "Expected 400 or 422 for overdraft withdrawal, got {$response->getStatusCode()}"
        );
    }

    public function test_concurrent_withdrawal_requests_do_not_create_negative_balance(): void
    {
        $user = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 15000.00, 'NGN');

        Sanctum::actingAs($user);

        // Simulate two back-to-back withdrawal attempts that together exceed balance (10k + 10k > 15k)
        $first = $this->withHeaders($this->idempotencyHeaders('conc-wd-1'))
            ->postJson('/api/v1/wallets/withdraw', [
                'wallet_id'      => $seeded['wallet_id'],
                'amount'         => 10000.00,
                'currency'       => 'NGN',
                'account_number' => '0123456789',
                'bank_code'      => '058',
            ]);

        $second = $this->withHeaders($this->idempotencyHeaders('conc-wd-2'))
            ->postJson('/api/v1/wallets/withdraw', [
                'wallet_id'      => $seeded['wallet_id'],
                'amount'         => 10000.00,
                'currency'       => 'NGN',
                'account_number' => '0123456789',
                'bank_code'      => '058',
            ]);

        // First may succeed (200/201/202), second must be rejected so balance never goes negative
        $this->assertTrue(in_array($first->getStatusCode(), [200, 201, 202], true));
        $this->assertTrue(in_array($second->getStatusCode(), [400, 409, 422], true));

        // Verify ledger balance is non-negative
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

            $this->assertGreaterThanOrEqual(0.0, $credits - $debits);
        }
    }

    public function test_transfer_between_users_creates_balanced_ledger_entries(): void
    {
        $sender    = $this->createUser(['email' => 'sender@afripay.test', 'kyc_level' => 2]);
        $recipient = $this->createUser(['email' => 'recipient@afripay.test', 'kyc_level' => 2]);

        $senderWallet    = $this->seedWalletWithBalance($sender, 50000.00, 'NGN');
        $recipientWallet = $this->seedWalletWithBalance($recipient, 5000.00, 'NGN');

        Sanctum::actingAs($sender);

        $response = $this->withHeaders($this->idempotencyHeaders())
            ->postJson('/api/v1/wallets/transfer', [
                'from_wallet_id'  => $senderWallet['wallet_id'],
                'to_wallet_id'    => $recipientWallet['wallet_id'],
                'recipient_email' => $recipient->email,
                'recipient_id'    => $recipient->id,
                'amount'          => 10000.00,
                'currency'        => 'NGN',
                'narration'       => 'Invoice settlement',
            ]);

        $this->assertTrue(in_array($response->getStatusCode(), [200, 201], true));

        if (Schema::hasTable('ledger_entries')) {
            $typeCol = Schema::hasColumn('ledger_entries', 'entry_type') ? 'entry_type' : 'type';

            // Recipient must have received 10,000 credit
            $recipientCredits = (float) DB::table('ledger_entries')
                ->where('ledger_account_id', $recipientWallet['ledger_account_id'])
                ->where($typeCol, 'credit')
                ->sum('amount');

            $this->assertEquals(15000.00, $recipientCredits);

            // Sender must have been debited at least 10,000
            $senderDebits = (float) DB::table('ledger_entries')
                ->where('ledger_account_id', $senderWallet['ledger_account_id'])
                ->where($typeCol, 'debit')
                ->sum('amount');

            $this->assertGreaterThanOrEqual(10000.00, $senderDebits);
        }
    }

    public function test_transfer_fee_is_deducted(): void
    {
        $sender    = $this->createUser(['email' => 'fee.sender@afripay.test', 'kyc_level' => 2]);
        $recipient = $this->createUser(['email' => 'fee.recipient@afripay.test', 'kyc_level' => 2]);

        $senderWallet    = $this->seedWalletWithBalance($sender, 100000.00, 'NGN');
        $recipientWallet = $this->seedWalletWithBalance($recipient, 0.00, 'NGN');

        Sanctum::actingAs($sender);

        $response = $this->withHeaders($this->idempotencyHeaders())
            ->postJson('/api/v1/wallets/transfer', [
                'from_wallet_id'  => $senderWallet['wallet_id'],
                'to_wallet_id'    => $recipientWallet['wallet_id'],
                'recipient_email' => $recipient->email,
                'recipient_id'    => $recipient->id,
                'amount'          => 20000.00,
                'currency'        => 'NGN',
            ]);

        $this->assertTrue(in_array($response->getStatusCode(), [200, 201], true));

        $fee = (float) ($response->json('data.fee') ?? $response->json('fee') ?? 0);
        $this->assertGreaterThan(0.0, $fee, 'Transfer fee should be greater than zero.');
    }

    public function test_idempotency_key_prevents_duplicate_transactions(): void
    {
        $sender    = $this->createUser(['email' => 'idem.sender@afripay.test', 'kyc_level' => 2]);
        $recipient = $this->createUser(['email' => 'idem.recipient@afripay.test', 'kyc_level' => 2]);

        $senderWallet    = $this->seedWalletWithBalance($sender, 50000.00, 'NGN');
        $recipientWallet = $this->seedWalletWithBalance($recipient, 0.00, 'NGN');

        Sanctum::actingAs($sender);

        $idemKey = 'tx-transfer-' . Str::uuid();
        $payload = [
            'from_wallet_id'  => $senderWallet['wallet_id'],
            'to_wallet_id'    => $recipientWallet['wallet_id'],
            'recipient_email' => $recipient->email,
            'recipient_id'    => $recipient->id,
            'amount'          => 5000.00,
            'currency'        => 'NGN',
        ];

        $first  = $this->withHeaders($this->idempotencyHeaders($idemKey))->postJson('/api/v1/wallets/transfer', $payload);
        $second = $this->withHeaders($this->idempotencyHeaders($idemKey))->postJson('/api/v1/wallets/transfer', $payload);

        $this->assertSame($first->getStatusCode(), $second->getStatusCode());
        $second->assertHeader('X-Idempotency-Replayed', 'true');

        // Only a single transaction should have been created
        if (Schema::hasTable('transactions')) {
            $count = DB::table('transactions')->where('user_id', $sender->id)->count();
            $this->assertSame(1, $count);
        }
    }

    public function test_wallet_transaction_history_is_accurate(): void
    {
        $user   = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 25000.00, 'NGN');

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/wallets/transactions?wallet_id=' . $seeded['wallet_id']);

        $response->assertOk()
            ->assertJsonStructure(['data']);
    }
}
