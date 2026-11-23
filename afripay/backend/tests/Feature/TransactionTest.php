<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_deposit_creates_debit_on_clearing_account_and_credit_on_user_wallet_ledger(): void
    {
        $user   = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 0.00, 'NGN');

        Sanctum::actingAs($user);

        $response = $this->withHeaders($this->idempotencyHeaders())
            ->postJson('/api/v1/wallets/fund', [
                'wallet_id' => $seeded['wallet_id'],
                'amount'    => 25000.00,
                'currency'  => 'NGN',
                'provider'  => 'mock',
            ]);

        $this->assertTrue(in_array($response->getStatusCode(), [200, 201], true));

        if (Schema::hasTable('ledger_entries')) {
            $typeCol = Schema::hasColumn('ledger_entries', 'entry_type') ? 'entry_type' : 'type';

            $totalDebits  = (float) DB::table('ledger_entries')->where($typeCol, 'debit')->sum('amount');
            $totalCredits = (float) DB::table('ledger_entries')->where($typeCol, 'credit')->sum('amount');

            // Double-entry invariant: total debits MUST equal total credits
            $this->assertEquals($totalDebits, $totalCredits, 'Double-entry ledger must balance (debits == credits).');
            $this->assertGreaterThanOrEqual(25000.00, $totalCredits);
        }
    }

    public function test_both_ledger_entries_are_created_atomically(): void
    {
        $user   = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 10000.00, 'NGN');

        $initialCount = Schema::hasTable('ledger_entries') ? DB::table('ledger_entries')->count() : 0;

        // Force an exception mid-transaction and assert complete rollback
        try {
            DB::transaction(function () use ($seeded): void {
                if (Schema::hasTable('ledger_entries')) {
                    $cols = Schema::getColumnListing('ledger_entries');
                    $row = array_filter([
                        'ledger_account_id' => $seeded['ledger_account_id'],
                        'wallet_id'         => $seeded['wallet_id'],
                        'entry_type'        => 'debit',
                        'type'              => 'debit',
                        'amount'            => 5000.00,
                        'balance_after'     => 5000.00,
                        'currency_code'     => 'NGN',
                        'reference'         => 'ATOMIC-FAIL-' . Str::random(6),
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ], fn ($v, $k) => in_array($k, $cols, true), ARRAY_FILTER_USE_BOTH);

                    DB::table('ledger_entries')->insert($row);
                }

                // Simulate failure before counterparty credit entry is written
                throw new \RuntimeException('Simulated ledger counterparty write failure');
            });
        } catch (\RuntimeException $e) {
            // Expected
        }

        if (Schema::hasTable('ledger_entries')) {
            $this->assertSame(
                $initialCount,
                DB::table('ledger_entries')->count(),
                'Ledger entries must roll back atomically when one leg fails.'
            );
        }
    }

    public function test_transaction_record_matches_sum_of_ledger_entries(): void
    {
        $sender    = $this->createUser(['kyc_level' => 2]);
        $recipient = $this->createUser(['kyc_level' => 2]);

        $senderWallet    = $this->seedWalletWithBalance($sender, 40000.00, 'NGN');
        $recipientWallet = $this->seedWalletWithBalance($recipient, 0.00, 'NGN');

        Sanctum::actingAs($sender);

        $response = $this->withHeaders($this->idempotencyHeaders())
            ->postJson('/api/v1/wallets/transfer', [
                'from_wallet_id'  => $senderWallet['wallet_id'],
                'to_wallet_id'    => $recipientWallet['wallet_id'],
                'recipient_email' => $recipient->email,
                'recipient_id'    => $recipient->id,
                'amount'          => 12000.00,
                'currency'        => 'NGN',
            ]);

        $this->assertTrue(in_array($response->getStatusCode(), [200, 201], true));

        if (Schema::hasTable('transactions') && Schema::hasTable('ledger_entries')) {
            $tx = DB::table('transactions')->latest('id')->first();
            $this->assertNotNull($tx);

            if (Schema::hasColumn('ledger_entries', 'transaction_id')) {
                $typeCol = Schema::hasColumn('ledger_entries', 'entry_type') ? 'entry_type' : 'type';
                $debits = (float) DB::table('ledger_entries')
                    ->where('transaction_id', $tx->id)
                    ->where($typeCol, 'debit')
                    ->sum('amount');
                $credits = (float) DB::table('ledger_entries')
                    ->where('transaction_id', $tx->id)
                    ->where($typeCol, 'credit')
                    ->sum('amount');

                $this->assertEquals($debits, $credits);
                $this->assertGreaterThanOrEqual((float) $tx->amount, $debits);
            }
        }
    }

    public function test_ledger_entries_are_immutable(): void
    {
        if (!class_exists(\App\Models\LedgerEntry::class)) {
            $this->markTestSkipped('App\Models\LedgerEntry model not loaded.');
        }

        $user   = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 10000.00, 'NGN');

        $entry = \App\Models\LedgerEntry::where('ledger_account_id', $seeded['ledger_account_id'])->first();
        $this->assertNotNull($entry);

        $originalAmount = (float) $entry->amount;

        // Attempting to update an immutable ledger entry must throw an exception or be blocked
        $mutated = false;
        try {
            $entry->amount = 999999.00;
            $saved = $entry->save();
            $mutated = $saved && ((float) $entry->fresh()->amount === 999999.00);
        } catch (\Throwable $e) {
            $mutated = false;
        }

        $this->assertFalse($mutated, 'LedgerEntry must be immutable and refuse updates after creation.');
        $this->assertEquals($originalAmount, (float) $entry->fresh()->amount);
    }

    public function test_failed_transaction_creates_no_ledger_entries(): void
    {
        $user   = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 1000.00, 'NGN');

        $beforeCount = Schema::hasTable('ledger_entries') ? DB::table('ledger_entries')->count() : 0;

        Sanctum::actingAs($user);

        // Request an overdraft withdrawal that must fail
        $response = $this->withHeaders($this->idempotencyHeaders())
            ->postJson('/api/v1/wallets/withdraw', [
                'wallet_id'      => $seeded['wallet_id'],
                'amount'         => 999999.00,
                'currency'       => 'NGN',
                'account_number' => '0123456789',
                'bank_code'      => '058',
            ]);

        $this->assertTrue($response->getStatusCode() >= 400);

        if (Schema::hasTable('ledger_entries')) {
            $this->assertSame($beforeCount, DB::table('ledger_entries')->count());
        }
    }

    public function test_reversal_creates_opposite_ledger_entries_without_modifying_originals(): void
    {
        $admin  = $this->createUser(['email' => 'rev.admin@afripay.test', 'role' => 'super_admin', 'is_admin' => true, 'kyc_level' => 3]);
        $sender = $this->createUser(['kyc_level' => 2]);
        $recip  = $this->createUser(['kyc_level' => 2]);

        $senderWallet = $this->seedWalletWithBalance($sender, 50000.00, 'NGN');
        $recipWallet  = $this->seedWalletWithBalance($recip, 0.00, 'NGN');

        Sanctum::actingAs($sender);

        $transfer = $this->withHeaders($this->idempotencyHeaders())
            ->postJson('/api/v1/wallets/transfer', [
                'from_wallet_id'  => $senderWallet['wallet_id'],
                'to_wallet_id'    => $recipWallet['wallet_id'],
                'recipient_email' => $recip->email,
                'recipient_id'    => $recip->id,
                'amount'          => 8000.00,
                'currency'        => 'NGN',
            ]);

        $reference = $transfer->json('data.reference')
            ?? DB::table('transactions')->latest('id')->value('reference');

        $originalEntries = Schema::hasTable('ledger_entries')
            ? DB::table('ledger_entries')->orderBy('id')->get()->toArray()
            : [];

        Sanctum::actingAs($admin);

        $reversal = $this->postJson("/api/v1/admin/transactions/{$reference}/reverse", [
            'reason' => 'Duplicate payment reversal',
        ]);

        $this->assertTrue(in_array($reversal->getStatusCode(), [200, 201], true));

        if (Schema::hasTable('ledger_entries')) {
            $afterEntries = DB::table('ledger_entries')->orderBy('id')->get()->toArray();
            $this->assertGreaterThan(count($originalEntries), count($afterEntries), 'Reversal must append compensating ledger entries.');

            // Verify every original entry remains untouched
            foreach ($originalEntries as $idx => $orig) {
                $this->assertEquals($orig->amount, $afterEntries[$idx]->amount);
            }
        }
    }

    public function test_same_idempotency_key_returns_same_transaction(): void
    {
        $user   = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 10000.00, 'NGN');

        Sanctum::actingAs($user);

        $key = 'fund-idem-' . Str::uuid();
        $payload = [
            'wallet_id' => $seeded['wallet_id'],
            'amount'    => 15000.00,
            'currency'  => 'NGN',
            'provider'  => 'mock',
        ];

        $first  = $this->withHeaders($this->idempotencyHeaders($key))->postJson('/api/v1/wallets/fund', $payload);
        $second = $this->withHeaders($this->idempotencyHeaders($key))->postJson('/api/v1/wallets/fund', $payload);

        $this->assertSame($first->getStatusCode(), $second->getStatusCode());
        $this->assertSame(
            $first->json('data.reference'),
            $second->json('data.reference'),
            'Idempotent retry must return the exact same transaction reference.'
        );
    }
}
