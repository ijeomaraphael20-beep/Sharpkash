<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentMethod extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'type',
        'provider_id',
        'is_active',
        'min_amount',
        'max_amount',
        'fee_type',
        'fee_amount',
        'fee_percentage',
        'fee_cap',
        'countries',
    ];

    protected function casts(): array
    {
        return [
            'is_active'      => 'boolean',
            'min_amount'     => 'decimal:8',
            'max_amount'     => 'decimal:8',
            'fee_amount'     => 'decimal:8',
            'fee_percentage' => 'decimal:4',
            'fee_cap'        => 'decimal:8',
            'countries'      => 'array',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(PaymentProvider::class, 'provider_id');
    }
}
