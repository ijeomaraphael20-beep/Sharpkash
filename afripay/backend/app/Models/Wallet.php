<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Wallet extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'user_id',
        'currency_id',
        'balance',
        'locked_balance',
        'total_deposited',
        'total_withdrawn',
        'ledger_account_id',
        'is_active',
        'is_primary',
    ];

    protected function casts(): array
    {
        return [
            'balance'         => 'decimal:8',
            'locked_balance'  => 'decimal:8',
            'total_deposited' => 'decimal:8',
            'total_withdrawn' => 'decimal:8',
            'is_active'       => 'boolean',
            'is_primary'      => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Wallet $wallet) {
            if (empty($wallet->uuid)) {
                $wallet->uuid = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class);
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(WalletAccount::class);
    }

    public function outgoingTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'from_wallet_id');
    }

    public function incomingTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'to_wallet_id');
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(Deposit::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    public function getAvailableBalanceAttribute(): string
    {
        return bcsub((string) $this->balance, (string) $this->locked_balance, 8);
    }
}
