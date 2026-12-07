<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BankAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'bank_code'      => $this->bank_code,
            'bank_name'      => $this->bank_name,
            'account_number' => $this->masked_account_number,
            'account_name'   => $this->account_name,
            'country_code'   => $this->country_code,
            'is_verified'    => (bool) $this->is_verified,
            'is_primary'     => (bool) $this->is_primary,
            'is_default'     => (bool) $this->is_primary,
            'created_at'     => $this->created_at?->toIso8601String(),
        ];
    }
}
