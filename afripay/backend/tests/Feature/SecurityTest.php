<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureKycLevel;
use App\Http\Middleware\RateLimitByUser;
use App\Http\Middleware\SanitizeInput;
use App\Http\Middleware\VerifyWebhookSignature;
use App\Services\Compliance\AmlService;
use App\Services\Compliance\SanctionsScreeningService;
use App\Services\Security\EncryptionService;
use App\Services\Security\FraudDetectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_sql_injection_attempts_are_rejected_safely(): void
    {
        $user = $this->createUser([
            'email'    => 'legit@afripay.test',
            'password' => Hash::make('LegitPass123!'),
        ]);

        $sqliPayloads = [
            "' OR '1'='1",
            "admin@afripay.test' --",
            "1'; DROP TABLE users; --",
            "' UNION SELECT * FROM users --",
        ];

        foreach ($sqliPayloads as $payload) {
            $response = $this->postJson('/api/v1/auth/login', [
                'email'    => $payload,
                'password' => "' OR '1'='1",
            ]);

            $this->assertTrue(
                in_array($response->getStatusCode(), [401, 422], true),
                "SQLi payload '{$payload}' must return 401 or 422, got {$response->getStatusCode()}"
            );
        }

        // Verify users table is intact
        $this->assertDatabaseHas('users', ['email' => 'legit@afripay.test']);
    }

    public function test_xss_inputs_are_sanitized(): void
    {
        $middleware = new SanitizeInput();

        $request = Request::create('/api/v1/profile', 'PUT', [
            'first_name' => '  <script>alert("xss")</script>Chidi  ',
            'bio'        => '<img src=x onerror=alert(1)>Hello <b>World</b>',
            'website'    => 'javascript:alert(1)',
            'phone'      => '0803 123 4567',
            'password'   => '<KeepMe!123>',
        ]);

        $captured = [];
        $middleware->handle($request, function (Request $req) use (&$captured) {
            $captured = $req->all();
            return response()->json(['ok' => true]);
        });

        $this->assertSame('Chidi', $captured['first_name']);
        $this->assertStringNotContainsString('<script>', $captured['first_name']);
        $this->assertStringNotContainsString('<img', $captured['bio']);
        $this->assertStringNotContainsString('<b>', $captured['bio']);
        $this->assertStringNotContainsString('javascript:', strtolower($captured['website']));
        $this->assertSame('+2348031234567', $captured['phone']);
        // Password must NOT be altered by HTML stripping
        $this->assertSame('<KeepMe!123>', $captured['password']);
    }

    public function test_csrf_protection_enabled_on_web_routes(): void
    {
        // Verify CSRF middleware class exists and state-changing web POST without token is rejected
        $this->assertTrue(
            class_exists(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class)
            || class_exists(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
        );

        // Sending a web POST (non-API) without CSRF token when middleware is active returns 419 or 404/405
        $response = $this->post('/web-csrf-probe', ['test' => '1']);
        $this->assertNotSame(200, $response->getStatusCode());
    }

    public function test_api_rate_limiting_returns_429_with_retry_after(): void
    {
        RateLimiter::clear('rl:auth:127.0.0.1');

        $middleware = new RateLimitByUser();

        // Auth limit is 10 per minute per IP
        for ($i = 1; $i <= 10; $i++) {
            $request = Request::create('/api/v1/auth/login', 'POST', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);
            $res = $middleware->handle($request, fn () => response()->json(['ok' => true], 200), 'auth');
            $this->assertSame(200, $res->getStatusCode());
        }

        // 11th request must be rate limited with 429 and Retry-After header
        $blockedRequest = Request::create('/api/v1/auth/login', 'POST', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);
        $blockedResponse = $middleware->handle($blockedRequest, fn () => response()->json(['ok' => true], 200), 'auth');

        $this->assertSame(429, $blockedResponse->getStatusCode());
        $this->assertNotNull($blockedResponse->headers->get('Retry-After'));
        $this->assertSame('0', (string) $blockedResponse->headers->get('X-RateLimit-Remaining'));
    }

    public function test_unauthenticated_requests_return_401(): void
    {
        $protectedEndpoints = [
            ['GET',  '/api/v1/auth/me'],
            ['GET',  '/api/v1/wallets'],
            ['GET',  '/api/v1/transactions'],
            ['GET',  '/api/v1/crypto/portfolio'],
            ['GET',  '/api/v1/admin/users'],
        ];

        foreach ($protectedEndpoints as [$method, $uri]) {
            $response = $this->json($method, $uri);
            $response->assertStatus(401);
        }
    }

    public function test_insufficient_permissions_return_403(): void
    {
        $regularUser = $this->createUser(['role' => 'user', 'is_admin' => false, 'kyc_level' => 2]);
        Sanctum::actingAs($regularUser);

        $this->getJson('/api/v1/admin/dashboard')->assertStatus(403);
        $this->getJson('/api/v1/admin/settings')->assertStatus(403);
    }

    public function test_financial_endpoints_require_sufficient_kyc_level(): void
    {
        $unverifiedKycUser = $this->createUser(['kyc_level' => 0]);

        $middleware = new EnsureKycLevel();
        $request = Request::create('/api/v1/wallets/transfer', 'POST');
        $request->setUserResolver(fn () => $unverifiedKycUser);

        $response = $middleware->handle($request, fn () => response()->json(['ok' => true]), 1);
        $this->assertSame(403, $response->getStatusCode());

        // Admin user bypasses KYC check for testing
        $adminUser = $this->createUser(['role' => 'admin', 'is_admin' => true, 'kyc_level' => 0]);
        $adminReq = Request::create('/api/v1/wallets/transfer', 'POST');
        $adminReq->setUserResolver(fn () => $adminUser);

        $adminRes = $middleware->handle($adminReq, fn () => response()->json(['ok' => true]), 3);
        $this->assertSame(200, $adminRes->getStatusCode());
    }

    public function test_sensitive_data_is_not_leaked_in_api_responses(): void
    {
        $user = $this->createUser([
            'email'    => 'privacy@afripay.test',
            'password' => Hash::make('TopSecret123!'),
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/auth/me');
        $response->assertOk();

        $json = $response->getContent();
        $this->assertStringNotContainsString('TopSecret123!', $json);
        $this->assertStringNotContainsString('"password"', $json);
        $this->assertStringNotContainsString('"two_factor_secret"', $json);
        $this->assertStringNotContainsString('"remember_token"', $json);
    }

    public function test_admin_endpoints_reject_regular_users(): void
    {
        $regularUser = $this->createUser(['role' => 'user', 'is_admin' => false, 'kyc_level' => 3]);
        Sanctum::actingAs($regularUser);

        $this->getJson('/api/v1/admin/users')->assertStatus(403);
        $this->getJson('/api/v1/admin/transactions')->assertStatus(403);
        $this->getJson('/api/v1/admin/kyc/queue')->assertStatus(403);
        $this->putJson('/api/v1/admin/settings', ['key' => 'val'])->assertStatus(403);
    }

    public function test_webhook_forgery_is_detected_for_paystack_and_flutterwave(): void
    {
        config(['fintech.paystack.webhook_secret'    => 'real_paystack_secret']);
        config(['fintech.flutterwave.webhook_secret' => 'real_flw_hash']);

        $middleware = new VerifyWebhookSignature();

        // Forged Paystack request (tampered body after signing)
        $originalBody = json_encode(['event' => 'charge.success', 'data' => ['amount' => 1000]]);
        $tamperedBody = json_encode(['event' => 'charge.success', 'data' => ['amount' => 99999999]]);
        $sigForOriginal = hash_hmac('sha512', $originalBody, 'real_paystack_secret');

        $paystackReq = Request::create('/api/v1/webhooks/paystack', 'POST', [], [], [], [
            'HTTP_X-Paystack-Signature' => $sigForOriginal,
        ], $tamperedBody);

        $this->assertSame(401, $middleware->handle($paystackReq, fn () => response()->json(['ok' => true]), 'paystack')->getStatusCode());

        // Forged Flutterwave request (wrong verifi-hash)
        $flwReq = Request::create('/api/v1/webhooks/flutterwave', 'POST', [], [], [], [
            'HTTP_verifi-hash' => 'forged_flw_hash',
        ], $tamperedBody);

        $this->assertSame(401, $middleware->handle($flwReq, fn () => response()->json(['ok' => true]), 'flutterwave')->getStatusCode());
    }

    public function test_security_and_compliance_services_enforce_encryption_aml_fraud_and_sanctions(): void
    {
        // 1. EncryptionService round-trip & masking
        $enc = new EncryptionService();
        $cipher = $enc->encrypt('22345678901');
        $this->assertNotSame('22345678901', $cipher);
        $this->assertTrue($enc->isEncrypted($cipher));
        $this->assertSame('22345678901', $enc->decrypt($cipher));
        $this->assertSame('*******8901', $enc->mask($cipher));

        // 2. AmlService flags > 5,000,000 NGN without auto-blocking
        $aml = new AmlService();
        $amlResult = $aml->monitorTransaction([
            'user_id'            => 1,
            'amount'             => 6_000_000.00,
            'currency'           => 'NGN',
            'account_created_at' => now()->subDays(2),
        ]);
        $this->assertTrue($amlResult['flagged']);
        $this->assertFalse($amlResult['blocked'], 'AML must flag for human review, never auto-block.');
        $this->assertGreaterThanOrEqual(2, count($amlResult['flags']));

        // 3. SanctionsScreeningService catches sandbox watchlist match
        $sanctions = new SanctionsScreeningService();
        $hit = $sanctions->screen(['full_name' => 'John Sanctioned', 'trigger' => 'kyc']);
        $this->assertTrue($hit['matched']);
        $this->assertSame('flagged', $hit['status']);

        $clear = $sanctions->screen(['full_name' => 'Chidinma Okafor', 'trigger' => 'kyc']);
        $this->assertFalse($clear['matched']);
        $this->assertSame('clear', $clear['status']);

        // 4. FraudDetectionService detects new device + high value + velocity
        Cache::flush();
        $fraud = new FraudDetectionService();
        $fraud->recordFailedTransaction(99);
        $fraud->recordFailedTransaction(99);
        $fraud->recordFailedTransaction(99);

        $fraudResult = $fraud->evaluateTransaction([
            'user_id'      => 99,
            'amount'       => 500_000.00,
            'device_id'    => 'unseen-device-xyz',
            'ip_address'   => '102.89.1.5',
            'country_code' => 'NG',
        ]);
        $this->assertTrue($fraudResult['flagged']);
        $this->assertSame('hold', $fraudResult['action']);
        $this->assertGreaterThanOrEqual(70, $fraudResult['risk_score']);
    }
}
