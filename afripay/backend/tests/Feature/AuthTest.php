<?php

namespace Tests\Feature;

use App\Services\Security\EncryptionService;
use App\Services\Security\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_with_valid_data(): void
    {
        $payload = [
            'first_name'            => 'Amaka',
            'last_name'             => 'Nwosu',
            'email'                 => 'amaka.nwosu@afripay.test',
            'phone'                 => '+2348031234567',
            'password'              => 'Str0ngP@ssword!',
            'password_confirmation' => 'Str0ngP@ssword!',
            'country_code'          => 'NG',
        ];

        $response = $this->postJson('/api/v1/auth/register', $payload);

        $response->assertStatus(201);
        $this->assertDatabaseHas('users', [
            'email' => 'amaka.nwosu@afripay.test',
        ]);
    }

    public function test_registration_fails_with_duplicate_email(): void
    {
        $this->createUser(['email' => 'duplicate@afripay.test']);

        $response = $this->postJson('/api/v1/auth/register', [
            'first_name'            => 'Tunde',
            'last_name'             => 'Bakare',
            'email'                 => 'duplicate@afripay.test',
            'phone'                 => '+2348061234567',
            'password'              => 'Str0ngP@ssword!',
            'password_confirmation' => 'Str0ngP@ssword!',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_registration_fails_with_invalid_phone(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'first_name'            => 'Kemi',
            'last_name'             => 'Adeyemi',
            'email'                 => 'kemi@afripay.test',
            'phone'                 => 'not-a-valid-phone-999',
            'password'              => 'Str0ngP@ssword!',
            'password_confirmation' => 'Str0ngP@ssword!',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_user_can_login_with_email_and_password(): void
    {
        $user = $this->createUser([
            'email'    => 'login.email@afripay.test',
            'password' => Hash::make('MySecret123!'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => $user->email,
            'password' => 'MySecret123!',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_user_can_login_with_phone_and_password(): void
    {
        $user = $this->createUser([
            'phone'    => '+2348039876543',
            'password' => Hash::make('MySecret123!'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'phone'    => '+2348039876543',
            'login'    => '+2348039876543',
            'password' => 'MySecret123!',
        ]);

        $response->assertOk();
    }

    public function test_login_fails_with_wrong_credentials(): void
    {
        $user = $this->createUser([
            'email'    => 'wrong.pass@afripay.test',
            'password' => Hash::make('CorrectPass123!'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => $user->email,
            'password' => 'WrongPassword!',
        ]);

        $response->assertStatus(401);
    }

    public function test_account_locked_after_five_failed_attempts(): void
    {
        $user = $this->createUser([
            'email'    => 'lockout@afripay.test',
            'password' => Hash::make('CorrectPass123!'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email'    => $user->email,
                'password' => 'WrongPass!',
            ]);
        }

        // 6th attempt even with correct password must be rejected (423 Locked or 429 Too Many Requests)
        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => $user->email,
            'password' => 'CorrectPass123!',
        ]);

        $this->assertTrue(
            in_array($response->getStatusCode(), [423, 429, 403], true),
            "Expected account lockout status (423/429/403), got {$response->getStatusCode()}"
        );
    }

    public function test_email_verification_flow(): void
    {
        $user = $this->createUser([
            'email'             => 'verify.me@afripay.test',
            'email_verified_at' => null,
        ]);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id'   => $user->id,
                'hash' => sha1($user->email),
            ]
        );

        $response = $this->getJson($verificationUrl);
        $response->assertOk();

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_password_reset_flow(): void
    {
        $user = $this->createUser([
            'email'    => 'reset.pass@afripay.test',
            'password' => Hash::make('OldPassword123!'),
        ]);

        $forgotResponse = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => $user->email,
        ]);
        $forgotResponse->assertOk();

        $token = Password::broker()->createToken($user);

        $resetResponse = $this->postJson('/api/v1/auth/reset-password', [
            'email'                 => $user->email,
            'token'                 => $token,
            'password'              => 'NewStr0ngP@ss!',
            'password_confirmation' => 'NewStr0ngP@ss!',
        ]);

        $resetResponse->assertOk();
        $this->assertTrue(Hash::check('NewStr0ngP@ss!', $user->fresh()->password));
    }

    public function test_two_factor_authentication_enable_and_disable(): void
    {
        $user = $this->createUser(['email' => '2fa.toggle@afripay.test']);
        $twoFactor = new TwoFactorService(new EncryptionService());

        $setup = $twoFactor->setupForUser($user);

        $this->assertNotEmpty($setup['secret']);
        $this->assertStringStartsWith('otpauth://totp/SharpKash:', $setup['qr_uri']);
        $this->assertCount(10, $setup['backup_codes']);

        $validCode = $twoFactor->getCurrentCode($setup['secret']);
        $this->assertTrue($twoFactor->confirmForUser($user->fresh(), $validCode));

        // Backup code works once and cannot be reused
        $backupCode = $setup['backup_codes'][0];
        $this->assertTrue($twoFactor->verifyForUser($user->fresh(), $backupCode));
        $this->assertFalse($twoFactor->verifyForUser($user->fresh(), $backupCode));

        // Disable 2FA clears stored secret
        $twoFactor->disableForUser($user->fresh());
        $this->assertNull($user->fresh()->two_factor_secret);
    }

    public function test_two_factor_required_when_enabled(): void
    {
        $user = $this->createUser([
            'email'    => '2fa.required@afripay.test',
            'password' => Hash::make('MySecret123!'),
        ]);

        $twoFactor = new TwoFactorService(new EncryptionService());
        $setup = $twoFactor->setupForUser($user);
        $validCode = $twoFactor->getCurrentCode($setup['secret']);
        $twoFactor->confirmForUser($user->fresh(), $validCode);

        // Invalid TOTP code must fail verification
        $this->assertFalse($twoFactor->verifyForUser($user->fresh(), '000000'));

        // Valid TOTP code in next slice succeeds
        $nextSliceTimestamp = time() + 30;
        $nextCode = $twoFactor->getCurrentCode($setup['secret'], $nextSliceTimestamp);
        $this->assertTrue($twoFactor->verifyCode($setup['secret'], $nextCode, null, 1, $nextSliceTimestamp));
    }

    public function test_logout_invalidates_token(): void
    {
        $user = $this->createUser(['email' => 'logout@afripay.test']);
        $plainTextToken = $user->createToken('test-device')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $plainTextToken)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        // Confirm token record was revoked in DB
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Subsequent authenticated request with old token must be rejected
        $this->withHeader('Authorization', 'Bearer ' . $plainTextToken)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }
}
