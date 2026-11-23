<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CryptoRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'asset_id',
        'buy_rate',
        'sell_rate',
        'market_rate',
        'spread_percentage',
        'quote_currency',
        'source',
        'is_active',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'buy_rate'          => 'decimal:8',
            'sell_rate'         => 'decimal:8',
            'market_rate'       => 'decimal:8',
            'spread_percentage' => 'decimal:4',
            'is_active'         => 'boolean',
            'expires_at'        => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(CryptoAsset::class, 'asset_id');
    }
}
