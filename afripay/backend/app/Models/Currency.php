<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Currency extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'symbol',
        'decimal_places',
        'is_crypto',
        'is_fiat',
        'is_active',
        'is_base_currency',
        'network_name',
        'min_amount',
        'max_amount',
    ];

    protected function casts(): array
    {
        return [
            'decimal_places'   => 'integer',
            'is_crypto'        => 'boolean',
            'is_fiat'          => 'boolean',
            'is_active'        => 'boolean',
            'is_base_currency' => 'boolean',
            'min_amount'       => 'decimal:8',
            'max_amount'       => 'decimal:8',
        ];
    }

    public function wallets(): HasMany
    {
        return $this->hasMany(Wallet::class);
    }
}
