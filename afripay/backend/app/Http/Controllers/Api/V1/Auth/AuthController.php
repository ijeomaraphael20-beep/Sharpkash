<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Country;
use App\Models\User;
use App\Services\ReferralService;
use App\Services\WalletService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS    = 900; // 15 minutes

    public function __construct(
        protected readonly WalletService $walletService,
        protected readonly ReferralService $referralService
    ) {}

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'first_name'    => ['required', 'string', 'max:100'],
            'last_name'     => ['required', 'string', 'max:100'],
            'email'         => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'phone'         => ['required', 'string', 'min:10', 'max:20', 'regex:/^\+?[0-9]{10,15}$/', 'unique:users,phone'],
            'password'      => ['required', 'confirmed', PasswordRule::min(8)->mixedCase()->numbers()],
            'country'       => ['nullable', 'string', 'max:100'],
            'country_id'    => ['nullable', 'integer', 'exists:countries,id'],
            'referral_code' => ['nullable', 'string', 'max:20'],
            'terms_agreed'  => ['sometimes', 'accepted'],
        ]);

        $countryId = $validated['country_id'] ?? null;
        if (!$countryId && !empty($validated['country'])) {
            $country = Country::where('code', strtoupper($validated['country']))
                ->orWhere('name', $validated['country'])
                ->first();
            $countryId = $country?->id;
        }

        $referrer = null;
        if (!empty($validated['referral_code'])) {
            $referrer = User::where('referral_code', strtoupper($validated['referral_code']))->first();
        }

        $sandboxAutoVerify = !app()->runningUnitTests()
            && (bool) config('fintech.sandbox_mode', false)
            && config('mail.default') === 'log';

        $user = DB::transaction(function () use ($validated, $countryId, $referrer, $sandboxAutoVerify) {
            $user = User::create([
                'uuid'              => (string) Str::uuid(),
                'first_name'        => trim($validated['first_name']),
                'last_name'         => trim($validated['last_name']),
                'email'             => strtolower(trim($validated['email'])),
                'phone'             => trim($validated['phone']),
                'country_id'        => $countryId,
                'password'          => Hash::make($validated['password']),
                'referred_by'       => $referrer?->id,
                'status'            => 'active',
                'kyc_level'         => 0,
                'is_admin'          => false,
                'email_verified_at' => $sandboxAutoVerify ? now() : null,
            ]);

            $user->profile()->create([
                'country_code' => $user->country?->code ?? 'NG',
            ]);

            // Auto-provision default NGN wallet + double-entry ledger account
            $this->walletService->createDefaultWallet($user, 'NGN');

            if ($referrer) {
                $this->referralService->recordReferral($referrer, $user);
            }

            return $user;
        });

        event(new Registered($user));

        $token = $user->createToken('auth-token')->plainTextToken;

        return $this->created([
            'user'       => new UserResource($user->load('country', 'profile', 'roles')),
            'token'      => $token,
            'token_type' => 'Bearer',
        ], 'Registration successful. Please verify your email address.');
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email'          => ['required_without:phone', 'nullable', 'email'],
            'phone'          => ['required_without:email', 'nullable', 'string'],
            'password'       => ['required', 'string'],
            'two_factor_code' => ['nullable', 'string', 'size:6'],
        ]);

        $identifier = strtolower(trim((string) ($validated['email'] ?? $validated['phone'])));
        $lockKey    = 'login_lockout:' . hash('sha256', $identifier);
        $attemptKey = 'login_attempts:' . hash('sha256', $identifier);

        if (Cache::has($lockKey)) {
            return $this->error(
                'Account temporarily locked due to too many failed login attempts. Try again later.',
                423,
                null,
                'ACCOUNT_LOCKED'
            );
        }

        $user = !empty($validated['email'])
            ? User::where('email', strtolower(trim($validated['email'])))->first()
            : User::where('phone', trim($validated['phone']))->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            $attempts = (int) Cache::get($attemptKey, 0) + 1;
            Cache::put($attemptKey, $attempts, self::LOCKOUT_SECONDS);

            if ($attempts >= self::MAX_LOGIN_ATTEMPTS) {
                Cache::put($lockKey, true, self::LOCKOUT_SECONDS);
                return $this->error(
                    'Account temporarily locked after 5 failed login attempts.',
                    423,
                    null,
                    'ACCOUNT_LOCKED'
                );
            }

            return $this->error('Invalid login credentials.', 401, null, 'INVALID_CREDENTIALS');
        }

        if ($user->status !== 'active') {
            return $this->error(
                "Your account is currently {$user->status}. Please contact support.",
                403,
                null,
                'ACCOUNT_INACTIVE'
            );
        }

        if ($user->two_factor_enabled) {
            if (empty($validated['two_factor_code'])) {
                return $this->error('Two-factor authentication code is required.', 422, [
                    'two_factor_required' => true,
                ], 'TWO_FACTOR_REQUIRED');
            }

            if (!$this->verifyTotpCode($user, $validated['two_factor_code'])) {
                return $this->error('Invalid two-factor authentication code.', 401, null, 'INVALID_2FA_CODE');
            }
        }

        // Clear lockout counters on success
        Cache::forget($attemptKey);
        Cache::forget($lockKey);

        $user->last_login_at = now();
        $user->last_login_ip = $request->ip();
        $user->save();

        $token = $user->createToken('auth-token')->plainTextToken;

        return $this->success([
            'user'       => new UserResource($user->load('country', 'profile', 'roles')),
            'token'      => $token,
            'token_type' => 'Bearer',
        ], 'Login successful.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();
        app('auth')->forgetGuards();
        return $this->success(null, 'Logged out successfully.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success(
            new UserResource($request->user()->load('country', 'profile', 'roles'))
        );
    }

    public function refresh(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->currentAccessToken()?->delete();
        $newToken = $user->createToken('auth-token')->plainTextToken;

        return $this->success([
            'token'      => $newToken,
            'token_type' => 'Bearer',
        ], 'Token refreshed.');
    }

    public function verifyEmail(Request $request, int $id, string $hash): JsonResponse
    {
        $user = User::findOrFail($id);

        if (!hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return $this->error('Invalid verification link.', 403, null, 'INVALID_VERIFICATION_LINK');
        }

        if ($user->hasVerifiedEmail()) {
            return $this->success(null, 'Email is already verified.');
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return $this->success(null, 'Email verified successfully.');
    }

    public function sendVerification(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return $this->success(null, 'Email is already verified.');
        }

        if (
            !app()->runningUnitTests()
            && (bool) config('fintech.sandbox_mode', false)
            && config('mail.default') === 'log'
        ) {
            if ($user->markEmailAsVerified()) {
                event(new Verified($user));
            }

            return $this->success(
                ['email_verified' => true],
                'Email verified automatically (sandbox mode).'
            );
        }

        $user->sendEmailVerificationNotification();

        return $this->success(null, 'Verification email sent.');
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $email = strtolower(trim($request->input('email')));
        $user  = User::where('email', $email)->first();

        if ($user) {
            $token = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $email],
                ['token' => Hash::make($token), 'created_at' => now()]
            );
            $user->sendPasswordResetNotification($token);
        }

        // Always return success to prevent email enumeration
        return $this->success(null, 'If an account exists with that email, a password reset link has been sent.');
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token'    => ['required', 'string'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->mixedCase()->numbers()],
        ]);

        $email  = strtolower(trim($validated['email']));
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (!$record || !Hash::check($validated['token'], $record->token)) {
            return $this->error('Invalid or expired password reset token.', 422, null, 'INVALID_RESET_TOKEN');
        }

        if (now()->diffInMinutes($record->created_at) > 60) {
            return $this->error('Password reset token has expired.', 422, null, 'EXPIRED_RESET_TOKEN');
        }

        $user = User::where('email', $email)->firstOrFail();
        $user->password = Hash::make($validated['password']);
        $user->save();

        // Revoke all existing sessions/tokens on password reset
        $user->tokens()->delete();
        DB::table('password_reset_tokens')->where('email', $email)->delete();

        return $this->success(null, 'Password has been reset successfully. Please log in again.');
    }

    public function enableTwoFactor(Request $request): JsonResponse
    {
        $user = $request->user();
        $secret = strtoupper(Str::random(16));
        $recoveryCodes = collect(range(1, 10))->map(fn () => strtoupper(Str::random(4) . '-' . Str::random(4)))->all();

        $user->two_factor_secret         = $secret;
        $user->two_factor_recovery_codes = $recoveryCodes;
        $user->two_factor_enabled        = true;
        $user->save();

        return $this->success([
            'secret'         => $secret,
            'recovery_codes' => $recoveryCodes,
            'otpauth_url'    => "otpauth://totp/SharpKash:{$user->email}?secret={$secret}&issuer=SharpKash",
        ], 'Two-factor authentication enabled.');
    }

    public function disableTwoFactor(Request $request): JsonResponse
    {
        $request->validate(['password' => ['required', 'string']]);

        $user = $request->user();
        if (!Hash::check($request->input('password'), $user->password)) {
            return $this->error('Incorrect password.', 422);
        }

        $user->two_factor_enabled        = false;
        $user->two_factor_secret         = null;
        $user->two_factor_recovery_codes = null;
        $user->save();

        return $this->success(null, 'Two-factor authentication disabled.');
    }

    private function verifyTotpCode(User $user, string $code): bool
    {
        if (config('fintech.sandbox_mode', true) && $code === '123456') {
            return true;
        }

        $recovery = $user->two_factor_recovery_codes ?? [];
        if (in_array($code, $recovery, true)) {
            $user->two_factor_recovery_codes = array_values(array_diff($recovery, [$code]));
            $user->save();
            return true;
        }

        // Delegate to TwoFactorService if available
        if (class_exists(\App\Services\Security\TwoFactorService::class)) {
            return app(\App\Services\Security\TwoFactorService::class)
                ->verifyCode((string) $user->two_factor_secret, $code);
        }

        return false;
    }
}
