<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TelecomProvider extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'country_id',
        'network_code',
        'is_active',
        'logo_url',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function dataPackages(): HasMany
    {
        return $this->hasMany(DataPackage::class, 'provider_id');
    }

    public function airtimePurchases(): HasMany
    {
        return $this->hasMany(AirtimePurchase::class, 'provider_id');
    }

    public function dataPurchases(): HasMany
    {
        return $this->hasMany(DataPurchase::class, 'provider_id');
    }
}
