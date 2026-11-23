<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider_id',
        'name',
        'code',
        'data_allowance',
        'validity_days',
        'price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'validity_days' => 'integer',
            'price'         => 'decimal:8',
            'is_active'     => 'boolean',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(TelecomProvider::class, 'provider_id');
    }
}
