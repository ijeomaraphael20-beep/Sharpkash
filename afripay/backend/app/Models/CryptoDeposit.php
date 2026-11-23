<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CryptoDeposit extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'user_id',
        'asset_id',
        'wallet_id',
        'network',
        'address',
        'amount',
        'blockchain_txhash',
        'status',
        'confirmations',
        'required_confirmations',
        'transaction_id',
    ];

    protected function casts(): array
    {
        return [
            'amount'                 => 'decimal:8',
            'confirmations'          => 'integer',
            'required_confirmations' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(CryptoAsset::class, 'asset_id');
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
