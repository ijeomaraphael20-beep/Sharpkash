<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExchangeRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'from_currency',
        'to_currency',
        'rate',
        'source',
        'is_active',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'rate'       => 'decimal:8',
            'is_active'  => 'boolean',
            'expires_at' => 'datetime',
        ];
    }
}
