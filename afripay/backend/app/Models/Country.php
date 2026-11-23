<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'phone_code',
        'currency_code',
        'flag_emoji',
        'flag_url',
        'capital',
        'region',
        'is_active',
        'is_supported',
    ];

    protected function casts(): array
    {
        return [
            'is_active'    => 'boolean',
            'is_supported' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function telecomProviders(): HasMany
    {
        return $this->hasMany(TelecomProvider::class);
    }

    public function billProviders(): HasMany
    {
        return $this->hasMany(BillProvider::class);
    }
}
