<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycVerification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'level',
        'status',
        'bvn_verified',
        'nin_verified',
        'document_verified',
        'address_verified',
        'selfie_verified',
        'liveness_verified',
        'provider_reference',
        'provider_response',
        'notes',
        'reviewed_by',
        'reviewed_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'level'             => 'integer',
            'bvn_verified'      => 'boolean',
            'nin_verified'      => 'boolean',
            'document_verified' => 'boolean',
            'address_verified'  => 'boolean',
            'selfie_verified'   => 'boolean',
            'liveness_verified' => 'boolean',
            'provider_response' => 'array',
            'reviewed_at'       => 'datetime',
            'expires_at'        => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
