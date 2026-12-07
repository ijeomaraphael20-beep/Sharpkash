<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BillPaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'uuid'               => $this->uuid,
            'provider'           => $this->provider?->name,
            'provider_slug'      => $this->provider?->slug,
            'category'           => $this->provider?->category?->name ?? 'Utility',
            'account_number'     => $this->account_number,
            'account_name'       => $this->account_name,
            'amount'             => (string) $this->amount,
            'fee'                => (string) $this->fee,
            'status'             => $this->status,
            'token'              => $this->token,
            'provider_reference' => $this->provider_reference,
            'reference'          => $this->transaction?->reference,
            'created_at'         => $this->created_at?->toIso8601String(),
        ];
    }
}
