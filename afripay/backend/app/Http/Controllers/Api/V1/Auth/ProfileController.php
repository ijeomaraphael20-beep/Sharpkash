<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\BankAccountResource;
use App\Http\Resources\UserResource;
use App\Models\BankAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password as PasswordRule;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return $this->success(
            new UserResource($request->user()->load('country', 'profile', 'roles'))
        );
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'first_name'    => ['sometimes', 'string', 'max:100'],
            'last_name'     => ['sometimes', 'string', 'max:100'],
            'phone'         => ['sometimes', 'string', 'min:10', 'max:20', 'unique:users,phone,' . $user->id],
            'date_of_birth' => ['sometimes', 'nullable', 'date', 'before:today'],
            'gender'        => ['sometimes', 'nullable', 'in:male,female,other,prefer_not_to_say'],
            'address'       => ['sometimes', 'nullable', 'string', 'max:500'],
            'city'          => ['sometimes', 'nullable', 'string', 'max:100'],
            'state'         => ['sometimes', 'nullable', 'string', 'max:100'],
            'postal_code'   => ['sometimes', 'nullable', 'string', 'max:20'],
            'country_code'  => ['sometimes', 'nullable', 'string', 'size:2'],
            'bio'           => ['sometimes', 'nullable', 'string', 'max:500'],
            'preferences'   => ['sometimes', 'nullable', 'array'],
        ]);

        $user->fill(array_intersect_key($validated, array_flip(['first_name', 'last_name', 'phone'])));
        $user->save();

        $profileFields = array_intersect_key($validated, array_flip([
            'date_of_birth', 'gender', 'address', 'city', 'state', 'postal_code', 'country_code', 'bio', 'preferences',
        ]));

        if (!empty($profileFields)) {
            $user->profile()->updateOrCreate(['user_id' => $user->id], $profileFields);
        }

        return $this->success(
            new UserResource($user->fresh(['country', 'profile', 'roles'])),
            'Profile updated successfully.'
        );
    }

    public function updateNotificationPreferences(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email_transactions' => ['sometimes', 'boolean'],
            'sms_transactions'   => ['sometimes', 'boolean'],
            'security_alerts'    => ['sometimes', 'boolean'],
            'marketing'          => ['sometimes', 'boolean'],
            'kyc_updates'        => ['sometimes', 'boolean'],
        ]);

        $user    = $request->user();
        $profile = $user->profile()->firstOrCreate(['user_id' => $user->id]);
        $prefs   = is_array($profile->preferences) ? $profile->preferences : [];

        $prefs['notifications'] = array_merge($prefs['notifications'] ?? [], $validated);
        $profile->preferences   = $prefs;
        $profile->save();

        return $this->success($prefs['notifications'], 'Notification preferences updated.');
    }

    public function updateAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $path = $request->file('avatar')->store("avatars/user_{$user->id}", 'public');
        $url  = Storage::disk('public')->url($path);

        $user->profile()->updateOrCreate(
            ['user_id' => $user->id],
            ['profile_photo' => $url]
        );

        return $this->success(['profile_photo' => $url], 'Avatar updated successfully.');
    }

    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'confirmed', PasswordRule::min(8)->mixedCase()->numbers()],
        ]);

        $user = $request->user();

        if (!Hash::check($validated['current_password'], $user->password)) {
            return $this->error('Current password is incorrect.', 422, [
                'current_password' => ['The provided current password does not match our records.'],
            ]);
        }

        $user->password = Hash::make($validated['password']);
        $user->save();

        // Revoke other tokens for security while preserving current session
        $currentTokenId = $user->currentAccessToken()?->id;
        $user->tokens()->where('id', '!=', $currentTokenId)->delete();

        return $this->success(null, 'Password changed successfully.');
    }

    public function bankAccounts(Request $request): JsonResponse
    {
        $accounts = $request->user()->bankAccounts()->latest()->get();
        return $this->success(BankAccountResource::collection($accounts));
    }

    public function addBankAccount(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bank_code'      => ['required', 'string', 'max:20'],
            'bank_name'      => ['required', 'string', 'max:150'],
            'account_number' => ['required', 'string', 'digits:10'],
            'account_name'   => ['required', 'string', 'max:255'],
            'country_code'   => ['sometimes', 'string', 'size:2'],
            'is_primary'     => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();

        if (!empty($validated['is_primary'])) {
            $user->bankAccounts()->update(['is_primary' => false]);
        }

        $account = BankAccount::create([
            'user_id'        => $user->id,
            'bank_code'      => $validated['bank_code'],
            'bank_name'      => $validated['bank_name'],
            'account_number' => $validated['account_number'],
            'account_name'   => $validated['account_name'],
            'country_code'   => strtoupper($validated['country_code'] ?? 'NG'),
            'is_verified'    => true,
            'is_primary'     => $validated['is_primary'] ?? ($user->bankAccounts()->count() === 0),
        ]);

        return $this->created(new BankAccountResource($account), 'Bank account added successfully.');
    }

    public function removeBankAccount(Request $request, int $id): JsonResponse
    {
        $account = BankAccount::where('user_id', $request->user()->id)->findOrFail($id);
        $account->delete();

        return $this->success(null, 'Bank account removed successfully.');
    }
}
