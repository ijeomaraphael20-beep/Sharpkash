<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'uuid'               => $this->uuid,
            'first_name'         => $this->first_name,
            'last_name'          => $this->last_name,
            'full_name'          => $this->full_name,
            'email'              => $this->email,
            'phone'              => $this->phone,
            'country'            => $this->whenLoaded('country', fn () => [
                'id'            => $this->country->id,
                'name'          => $this->country->name,
                'code'          => $this->country->code,
                'currency_code' => $this->country->currency_code,
            ]),
            'referral_code'      => $this->referral_code,
            'status'             => $this->status,
            'is_active'          => $this->status === 'active',
            'kyc_level'          => (int) $this->kyc_level,
            'kyc_status'         => ((int) $this->kyc_level) >= 1 ? 'verified' : 'unverified',
            'is_admin'           => (bool) $this->is_admin,
            'role'               => $this->is_admin ? 'admin' : 'customer',
            'email_verified'     => $this->email_verified_at !== null,
            'email_verified_at'  => $this->email_verified_at?->toIso8601String(),
            'two_factor_enabled' => $this->two_factor_enabled,
            'roles'              => $this->whenLoaded('roles', fn () => $this->roles->pluck('slug')),
            'profile'            => $this->whenLoaded('profile', fn () => [
                'date_of_birth' => $this->profile->date_of_birth?->format('Y-m-d'),
                'gender'        => $this->profile->gender,
                'address'       => $this->profile->address,
                'city'          => $this->profile->city,
                'state'         => $this->profile->state,
                'postal_code'   => $this->profile->postal_code,
                'country_code'  => $this->profile->country_code,
                'profile_photo' => $this->profile->profile_photo,
                'has_bvn'       => !empty($this->profile->bvn),
                'has_nin'       => !empty($this->profile->nin),
            ]),
            'last_login_at'      => $this->last_login_at?->toIso8601String(),
            'created_at'         => $this->created_at?->toIso8601String(),
        ];
    }
}
