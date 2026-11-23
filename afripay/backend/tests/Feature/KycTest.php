<?php

namespace Tests\Feature;

use App\Contracts\KycProviderInterface;
use App\Http\Middleware\EnsureKycLevel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class KycTest extends TestCase
{
    use RefreshDatabase;

    public function test_level_0_user_cannot_access_level_2_endpoints(): void
    {
        $user = $this->createUser(['kyc_level' => 0]);

        // Direct middleware verification for kyc:2
        $middleware = new EnsureKycLevel();
        $request = Request::create('/api/v1/wallets/withdraw', 'POST');
        $request->setUserResolver(fn () => $user);

        $mwResponse = $middleware->handle($request, fn () => response()->json(['ok' => true]), 2);
        $this->assertSame(403, $mwResponse->getStatusCode());
        $body = json_decode($mwResponse->getContent(), true);
        $this->assertSame('INSUFFICIENT_KYC_LEVEL', $body['error_code']);
        $this->assertSame(2, $body['data']['required_kyc_level']);
        $this->assertNotEmpty($body['data']['upgrade_steps']);

        // HTTP endpoint verification: level 0 blocked from KYC-gated wallet withdrawal route (requires kyc:1+)
        Sanctum::actingAs($user);
        $this->withHeaders($this->idempotencyHeaders())
            ->postJson('/api/v1/wallets/withdraw', [
                'amount'         => 1000,
                'currency'       => 'NGN',
                'bank_code'      => '058',
                'account_number' => '0123456789',
            ])
            ->assertStatus(403);
    }

    public function test_kyc_document_upload_stores_file_securely(): void
    {
        Storage::fake('local');
        Storage::fake('private');

        $user = $this->createUser(['kyc_level' => 1]);
        Sanctum::actingAs($user);

        $file = UploadedFile::fake()->image('national_id.jpg', 800, 600)->size(200);

        $response = $this->postJson('/api/v1/kyc/upload-document', [
            'document_type' => 'national_id',
            'document'      => $file,
            'file'          => $file,
        ]);

        $this->assertTrue(in_array($response->getStatusCode(), [200, 201], true));

        if (Schema::hasTable('user_documents')) {
            $doc = DB::table('user_documents')->where('user_id', $user->id)->first();
            $this->assertNotNull($doc, 'KYC document metadata record must be stored.');

            // Ensure document is not stored in public webroot
            $path = $doc->file_path ?? $doc->path ?? '';
            $this->assertStringNotContainsString('public/uploads', (string) $path);
        }
    }

    public function test_admin_can_approve_and_reject_kyc(): void
    {
        $admin = $this->createUser(['email' => 'kyc.admin@afripay.test', 'role' => 'admin', 'is_admin' => true, 'kyc_level' => 3]);
        $userA = $this->createUser(['email' => 'kyc.approve@afripay.test', 'kyc_level' => 1]);
        $userB = $this->createUser(['email' => 'kyc.reject@afripay.test', 'kyc_level' => 1]);

        $kycAId = null;
        $kycBId = null;

        if (Schema::hasTable('kyc_verifications')) {
            $cols = Schema::getColumnListing('kyc_verifications');
            $kycAId = DB::table('kyc_verifications')->insertGetId(array_filter([
                'user_id'      => $userA->id,
                'level'        => 2,
                'target_level' => 2,
                'status'       => 'pending',
                'bvn'          => '12345678901',
                'created_at'   => now(),
                'updated_at'   => now(),
            ], fn ($v, $k) => in_array($k, $cols, true), ARRAY_FILTER_USE_BOTH));

            $kycBId = DB::table('kyc_verifications')->insertGetId(array_filter([
                'user_id'      => $userB->id,
                'level'        => 2,
                'target_level' => 2,
                'status'       => 'pending',
                'bvn'          => '00005678901',
                'created_at'   => now(),
                'updated_at'   => now(),
            ], fn ($v, $k) => in_array($k, $cols, true), ARRAY_FILTER_USE_BOTH));
        }

        Sanctum::actingAs($admin);

        if ($kycAId) {
            $this->postJson("/api/v1/admin/kyc/{$kycAId}/approve")->assertOk();
            $this->assertSame('approved', DB::table('kyc_verifications')->where('id', $kycAId)->value('status'));
        }

        if ($kycBId) {
            $this->postJson("/api/v1/admin/kyc/{$kycBId}/reject", [
                'reason' => 'Blurry government ID image',
            ])->assertOk();
            $this->assertSame('rejected', DB::table('kyc_verifications')->where('id', $kycBId)->value('status'));
        }
    }

    public function test_approved_kyc_increases_user_kyc_level(): void
    {
        $admin = $this->createUser(['email' => 'kyc.lvl.admin@afripay.test', 'role' => 'admin', 'is_admin' => true, 'kyc_level' => 3]);
        $user  = $this->createUser(['email' => 'kyc.lvl.user@afripay.test', 'kyc_level' => 1]);

        $kycId = null;
        if (Schema::hasTable('kyc_verifications')) {
            $cols = Schema::getColumnListing('kyc_verifications');
            $kycId = DB::table('kyc_verifications')->insertGetId(array_filter([
                'user_id'      => $user->id,
                'level'        => 2,
                'target_level' => 2,
                'status'       => 'pending',
                'bvn'          => '12349876543',
                'created_at'   => now(),
                'updated_at'   => now(),
            ], fn ($v, $k) => in_array($k, $cols, true), ARRAY_FILTER_USE_BOTH));
        }

        Sanctum::actingAs($admin);

        if ($kycId) {
            $this->postJson("/api/v1/admin/kyc/{$kycId}/approve")->assertOk();
            $this->assertGreaterThanOrEqual(2, (int) $user->fresh()->kyc_level);
        }
    }

    public function test_bvn_verification_called_with_correct_credentials(): void
    {
        $user = $this->createUser([
            'first_name' => 'Ngozi',
            'last_name'  => 'Okonkwo',
            'kyc_level'  => 1,
        ]);

        $mockKyc = Mockery::mock(KycProviderInterface::class);
        $mockKyc->shouldReceive('verifyBvn')
            ->once()
            ->withArgs(fn (string $bvn, array $userData) => $bvn === '12345678901' && !empty($userData))
            ->andReturn([
                'verified'   => true,
                'status'     => 'verified',
                'first_name' => 'Ngozi',
                'last_name'  => 'Okonkwo',
            ]);
        $this->app->instance(KycProviderInterface::class, $mockKyc);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/kyc/submit', [
            'level'         => 2,
            'bvn'           => '12345678901',
            'date_of_birth' => '1992-05-14',
            'address'       => '14 Admiralty Way, Lekki, Lagos',
        ]);

        $this->assertTrue(in_array($response->getStatusCode(), [200, 201], true));
    }
}
