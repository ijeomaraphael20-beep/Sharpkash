<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deposit extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id',
        'user_id',
        'wallet_id',
        'payment_method_id',
        'amount',
        'fee',
        'net_amount',
        'currency_code',
        'status',
        'provider_reference',
        'provider_response',
        'webhook_verified',
        'checkout_url',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'amount'            => 'decimal:8',
            'fee'               => 'decimal:8',
            'net_amount'        => 'decimal:8',
            'provider_response' => 'array',
            'webhook_verified'  => 'boolean',
            'expires_at'        => 'datetime',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }
}
