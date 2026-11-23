<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'uuid'               => $this->uuid,
            'reference'          => $this->reference,
            'type'               => $this->type,
            'status'             => $this->status,
            'amount'             => (string) $this->amount,
            'fee'                => (string) $this->fee,
            'net_amount'         => (string) $this->net_amount,
            'currency'           => $this->currency_code,
            'currency_code'      => $this->currency_code,
            'description'        => $this->description,
            'from_wallet_id'     => $this->from_wallet_id,
            'to_wallet_id'       => $this->to_wallet_id,
            'provider_reference' => $this->provider_reference,
            'metadata'           => $this->metadata,
            'completed_at'       => $this->completed_at?->toIso8601String(),
            'failed_at'          => $this->failed_at?->toIso8601String(),
            'failed_reason'      => $this->failed_reason,
            'user'               => $this->whenLoaded('user', fn () => [
                'id'    => $this->user->id,
                'name'  => $this->user->full_name,
                'email' => $this->user->email,
            ]),
            'created_at'         => $this->created_at?->toIso8601String(),
        ];
    }
}
