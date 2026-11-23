<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyWebhookSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    protected string $paystackSecret = 'sk_test_afripay_paystack_secret';

    protected function setUp(): void
    {
        parent::setUp();
        config(['fintech.paystack.webhook_secret' => $this->paystackSecret]);
        config(['fintech.paystack.secret_key'     => $this->paystackSecret]);
        config(['services.paystack.webhook_secret' => $this->paystackSecret]);
    }

    public function test_valid_paystack_webhook_signature_is_accepted(): void
    {
        $payload = json_encode([
            'event' => 'charge.success',
            'data'  => [
                'id'        => 10001,
                'reference' => 'DEP-' . Str::upper(Str::random(10)),
                'amount'    => 500000, // 5,000 NGN in kobo
                'currency'  => 'NGN',
                'status'    => 'success',
            ],
        ]);

        $signature = hash_hmac('sha512', $payload, $this->paystackSecret);

        // Verify middleware directly accepts valid HMAC-SHA512 signature
        $middleware = new VerifyWebhookSignature();
        $request = Request::create('/api/v1/webhooks/paystack', 'POST', [], [], [], [
            'HTTP_X-Paystack-Signature' => $signature,
            'CONTENT_TYPE'              => 'application/json',
        ], $payload);

        $middlewareResponse = $middleware->handle($request, fn () => response()->json(['status' => 'ok'], 200), 'paystack');
        $this->assertSame(200, $middlewareResponse->getStatusCode());

        // Also test HTTP webhook endpoint
        $httpResponse = $this->call(
            'POST',
            '/api/v1/webhooks/paystack',
            [],
            [],
            [],
            [
                'HTTP_X-Paystack-Signature' => $signature,
                'CONTENT_TYPE'              => 'application/json',
            ],
            $payload
        );

        $this->assertTrue(in_array($httpResponse->getStatusCode(), [200, 202], true));
    }

    public function test_invalid_signature_is_rejected_with_401(): void
    {
        $payload = json_encode([
            'event' => 'charge.success',
            'data'  => ['reference' => 'DEP-FORGED-001', 'amount' => 100000],
        ]);

        $middleware = new VerifyWebhookSignature();
        $request = Request::create('/api/v1/webhooks/paystack', 'POST', [], [], [], [
            'HTTP_X-Paystack-Signature' => 'forged_invalid_signature_abcdef',
            'CONTENT_TYPE'              => 'application/json',
        ], $payload);

        $response = $middleware->handle($request, fn () => response()->json(['ok' => true], 200), 'paystack');

        $this->assertSame(401, $response->getStatusCode());
        $this->assertStringContainsString('INVALID_WEBHOOK_SIGNATURE', $response->getContent());

        // Also verify endpoint rejects forged signature
        $httpResponse = $this->call(
            'POST',
            '/api/v1/webhooks/paystack',
            [],
            [],
            [],
            [
                'HTTP_X-Paystack-Signature' => 'invalid_sig_xyz',
                'CONTENT_TYPE'              => 'application/json',
            ],
            $payload
        );

        $httpResponse->assertStatus(401);
    }

    public function test_duplicate_webhook_event_is_ignored_idempotently(): void
    {
        $user   = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 0.00, 'NGN');
        $ref    = 'DEP-IDEM-' . Str::upper(Str::random(8));

        if (Schema::hasTable('transactions')) {
            $cols = Schema::getColumnListing('transactions');
            $txRow = array_filter([
                'uuid'            => (string) Str::uuid(),
                'user_id'         => $user->id,
                'wallet_id'       => $seeded['wallet_id'],
                'to_wallet_id'    => $seeded['wallet_id'],
                'reference'       => $ref,
                'idempotency_key' => 'idem-' . $ref,
                'type'            => 'deposit',
                'amount'          => 10000.00,
                'fee'             => 0.00,
                'net_amount'      => 10000.00,
                'currency_code'   => 'NGN',
                'status'          => 'pending',
                'created_at'      => now(),
                'updated_at'      => now(),
            ], fn ($v, $k) => in_array($k, $cols, true), ARRAY_FILTER_USE_BOTH);
            DB::table('transactions')->insert($txRow);
        }

        $payload = json_encode([
            'event' => 'charge.success',
            'data'  => [
                'id'        => 555001,
                'reference' => $ref,
                'amount'    => 1000000, // 10,000 NGN in kobo
                'currency'  => 'NGN',
                'status'    => 'success',
            ],
        ]);
        $signature = hash_hmac('sha512', $payload, $this->paystackSecret);

        $headers = [
            'HTTP_X-Paystack-Signature' => $signature,
            'CONTENT_TYPE'              => 'application/json',
        ];

        $first  = $this->call('POST', '/api/v1/webhooks/paystack', [], [], [], $headers, $payload);
        $second = $this->call('POST', '/api/v1/webhooks/paystack', [], [], [], $headers, $payload);

        $this->assertTrue(in_array($first->getStatusCode(), [200, 202], true));
        $this->assertTrue(in_array($second->getStatusCode(), [200, 202], true));

        // Ensure wallet wasn't double-credited
        if ($seeded['ledger_account_id'] && Schema::hasTable('ledger_entries')) {
            $typeCol = Schema::hasColumn('ledger_entries', 'entry_type') ? 'entry_type' : 'type';
            $credits = (float) DB::table('ledger_entries')
                ->where('ledger_account_id', $seeded['ledger_account_id'])
                ->where($typeCol, 'credit')
                ->sum('amount');

            $this->assertLessThanOrEqual(10000.00, $credits, 'Duplicate webhook must never double-credit wallet.');
        }
    }

    public function test_deposit_confirmed_via_webhook_updates_transaction_status(): void
    {
        $user   = $this->createUser(['kyc_level' => 2]);
        $seeded = $this->seedWalletWithBalance($user, 0.00, 'NGN');
        $ref    = 'DEP-CONF-' . Str::upper(Str::random(8));

        if (Schema::hasTable('transactions')) {
            $cols = Schema::getColumnListing('transactions');
            $txRow = array_filter([
                'uuid'            => (string) Str::uuid(),
                'user_id'         => $user->id,
                'wallet_id'       => $seeded['wallet_id'],
                'to_wallet_id'    => $seeded['wallet_id'],
                'reference'       => $ref,
                'idempotency_key' => 'idem-' . $ref,
                'type'            => 'deposit',
                'amount'          => 25000.00,
                'fee'             => 0.00,
                'net_amount'      => 25000.00,
                'currency_code'   => 'NGN',
                'status'          => 'pending',
                'created_at'      => now(),
                'updated_at'      => now(),
            ], fn ($v, $k) => in_array($k, $cols, true), ARRAY_FILTER_USE_BOTH);
            DB::table('transactions')->insert($txRow);
        }

        $payload = json_encode([
            'event' => 'charge.success',
            'data'  => [
                'id'        => 888002,
                'reference' => $ref,
                'amount'    => 2500000,
                'currency'  => 'NGN',
                'status'    => 'success',
            ],
        ]);
        $signature = hash_hmac('sha512', $payload, $this->paystackSecret);

        $response = $this->call(
            'POST',
            '/api/v1/webhooks/paystack',
            [],
            [],
            [],
            [
                'HTTP_X-Paystack-Signature' => $signature,
                'CONTENT_TYPE'              => 'application/json',
            ],
            $payload
        );

        $this->assertTrue(in_array($response->getStatusCode(), [200, 202], true));

        if (Schema::hasTable('transactions')) {
            $status = DB::table('transactions')->where('reference', $ref)->value('status');
            $this->assertSame('completed', $status);
        }
    }

    public function test_webhook_verification_failure_is_logged(): void
    {
        Log::spy();

        $payload = json_encode(['event' => 'charge.success', 'data' => []]);
        $middleware = new VerifyWebhookSignature();
        $request = Request::create('/api/v1/webhooks/paystack', 'POST', [], [], [], [
            'HTTP_X-Paystack-Signature' => 'bad_signature',
            'CONTENT_TYPE'              => 'application/json',
        ], $payload);

        $response = $middleware->handle($request, fn () => response()->json(['ok' => true]), 'paystack');
        $this->assertSame(401, $response->getStatusCode());

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(fn ($message, $context) => str_contains($message, 'Webhook signature verification failed') && ($context['verified'] ?? true) === false);
    }
}
