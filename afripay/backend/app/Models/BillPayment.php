<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class BillPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'user_id',
        'wallet_id',
        'transaction_id',
        'provider_id',
        'account_number',
        'account_name',
        'amount',
        'fee',
        'status',
        'token',
        'provider_reference',
        'provider_response',
    ];

    protected function casts(): array
    {
        return [
            'account_number'    => 'encrypted',
            'amount'            => 'decimal:8',
            'fee'               => 'decimal:8',
            'provider_response' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (BillPayment $payment) {
            if (empty($payment->uuid)) {
                $payment->uuid = (string) Str::uuid();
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
        return $this->belongsTo(BillProvider::class, 'provider_id');
    }
}
