<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DataPurchase extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'user_id',
        'wallet_id',
        'transaction_id',
        'provider_id',
        'package_id',
        'phone_number',
        'amount',
        'status',
        'provider_reference',
        'provider_response',
    ];

    protected function casts(): array
    {
        return [
            'phone_number'      => 'encrypted',
            'amount'            => 'decimal:8',
            'provider_response' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (DataPurchase $purchase) {
            if (empty($purchase->uuid)) {
                $purchase->uuid = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(TelecomProvider::class, 'provider_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(DataPackage::class, 'package_id');
    }
}
