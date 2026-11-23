<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankTransfer extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id',
        'user_id',
        'from_wallet_id',
        'bank_code',
        'bank_name',
        'account_number',
        'account_name',
        'amount',
        'fee',
        'currency_code',
        'status',
        'provider_reference',
        'provider_response',
        'narration',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'account_number'    => 'encrypted',
            'amount'            => 'decimal:8',
            'fee'               => 'decimal:8',
            'provider_response' => 'array',
            'completed_at'      => 'datetime',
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

    public function fromWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'from_wallet_id');
    }
}
