<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Transaction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'user_id',
        'type',
        'status',
        'amount',
        'fee',
        'net_amount',
        'currency_code',
        'description',
        'reference',
        'idempotency_key',
        'from_wallet_id',
        'to_wallet_id',
        'provider_reference',
        'provider_response',
        'metadata',
        'completed_at',
        'failed_at',
        'failed_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount'            => 'decimal:8',
            'fee'               => 'decimal:8',
            'net_amount'        => 'decimal:8',
            'provider_response' => 'array',
            'metadata'          => 'array',
            'completed_at'      => 'datetime',
            'failed_at'         => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Transaction $tx) {
            if (empty($tx->uuid)) {
                $tx->uuid = (string) Str::uuid();
            }
            if (empty($tx->reference)) {
                $tx->reference = 'AFP-' . strtoupper(Str::random(12));
            }
            if (empty($tx->idempotency_key)) {
                $tx->idempotency_key = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fromWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'from_wallet_id');
    }

    public function toWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'to_wallet_id');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function fees(): HasMany
    {
        return $this->hasMany(TransactionFee::class);
    }

    public function deposit(): HasOne
    {
        return $this->hasOne(Deposit::class);
    }

    public function withdrawal(): HasOne
    {
        return $this->hasOne(Withdrawal::class);
    }

    public function bankTransfer(): HasOne
    {
        return $this->hasOne(BankTransfer::class);
    }
}
