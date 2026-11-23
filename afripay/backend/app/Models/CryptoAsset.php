<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CryptoAsset extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'symbol',
        'network_name',
        'contract_address',
        'decimals',
        'logo_url',
        'is_active',
        'is_tradeable',
        'is_deposit_enabled',
        'is_withdrawal_enabled',
        'min_buy',
        'max_buy',
        'min_sell',
        'max_sell',
        'min_deposit',
        'min_withdrawal',
        'withdrawal_fee',
    ];

    protected function casts(): array
    {
        return [
            'decimals'              => 'integer',
            'is_active'             => 'boolean',
            'is_tradeable'          => 'boolean',
            'is_deposit_enabled'    => 'boolean',
            'is_withdrawal_enabled' => 'boolean',
            'min_buy'               => 'decimal:8',
            'max_buy'               => 'decimal:8',
            'min_sell'              => 'decimal:8',
            'max_sell'              => 'decimal:8',
            'min_deposit'           => 'decimal:8',
            'min_withdrawal'        => 'decimal:8',
            'withdrawal_fee'        => 'decimal:8',
        ];
    }

    public function rates(): HasMany
    {
        return $this->hasMany(CryptoRate::class, 'asset_id');
    }

    public function latestRate(): HasOne
    {
        return $this->hasOne(CryptoRate::class, 'asset_id')->latestOfMany();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(CryptoOrder::class, 'asset_id');
    }
}
