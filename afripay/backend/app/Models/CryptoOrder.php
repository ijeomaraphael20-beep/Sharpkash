<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class CryptoOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'user_id',
        'asset_id',
        'type',
        'status',
        'amount_crypto',
        'amount_ngn',
        'rate_used',
        'fee',
        'transaction_id',
        'idempotency_key',
        'metadata',
        'completed_at',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount_crypto' => 'decimal:8',
            'amount_ngn'    => 'decimal:8',
            'rate_used'     => 'decimal:8',
            'fee'           => 'decimal:8',
            'metadata'      => 'array',
            'completed_at'  => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (CryptoOrder $order) {
            if (empty($order->uuid)) {
                $order->uuid = (string) Str::uuid();
            }
            if (empty($order->idempotency_key)) {
                $order->idempotency_key = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(CryptoAsset::class, 'asset_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
