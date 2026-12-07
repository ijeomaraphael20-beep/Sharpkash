<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CryptoOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'uuid'           => $this->uuid,
            'reference'      => $this->transaction?->reference ?? $this->uuid,
            'type'           => $this->type,
            'status'         => $this->status,
            'asset'          => $this->asset?->symbol,
            'asset_name'     => $this->asset?->name,
            'amount'         => (string) $this->amount_crypto,
            'amount_crypto'  => (string) $this->amount_crypto,
            'total'          => (string) $this->amount_ngn,
            'amount_ngn'     => (string) $this->amount_ngn,
            'rate_used'      => (string) $this->rate_used,
            'fee'            => (string) $this->fee,
            'transaction_id' => $this->transaction_id,
            'metadata'       => $this->metadata,
            'completed_at'   => $this->completed_at?->toIso8601String(),
            'failure_reason' => $this->failure_reason,
            'created_at'     => $this->created_at?->toIso8601String(),
        ];
    }
}
