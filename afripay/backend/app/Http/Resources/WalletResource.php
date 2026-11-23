<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'uuid'              => $this->uuid,
            'currency_id'       => $this->currency_id,
            'currency'          => $this->currency?->code ?? null,
            'currency_name'     => $this->currency?->name ?? null,
            'currency_symbol'   => $this->currency?->symbol ?? null,
            'is_crypto'         => (bool) ($this->currency?->is_crypto ?? false),
            'balance'           => (string) $this->balance,
            'locked_balance'    => (string) $this->locked_balance,
            'available_balance' => $this->available_balance,
            'total_deposited'   => (string) $this->total_deposited,
            'total_withdrawn'   => (string) $this->total_withdrawn,
            'is_active'         => $this->is_active,
            'is_primary'        => $this->is_primary,
            'updated_at'        => $this->updated_at?->toIso8601String(),
        ];
    }
}
