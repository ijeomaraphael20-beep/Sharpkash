<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class WalletAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'wallet_id',
        'provider',
        'bank_name',
        'bank_code',
        'account_number',
        'account_name',
        'currency_code',
        'provider_reference',
        'provider_response',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'provider_response' => 'array',
            'is_active'         => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (WalletAccount $account) {
            if (empty($account->uuid)) {
                $account->uuid = (string) Str::uuid();
            }
        });
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }
}
