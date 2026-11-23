<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentProvider extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'type',
        'is_active',
        'is_sandbox',
        'config',
        'supported_countries',
    ];

    protected $hidden = [
        'config',
    ];

    protected function casts(): array
    {
        return [
            'is_active'           => 'boolean',
            'is_sandbox'          => 'boolean',
            'config'              => 'encrypted:array',
            'supported_countries' => 'array',
        ];
    }

    public function paymentMethods(): HasMany
    {
        return $this->hasMany(PaymentMethod::class, 'provider_id');
    }
}
