<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlockchainTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'txhash',
        'network',
        'from_address',
        'to_address',
        'amount',
        'fee',
        'status',
        'confirmations',
        'block_number',
        'raw_data',
    ];

    protected function casts(): array
    {
        return [
            'amount'        => 'decimal:8',
            'fee'           => 'decimal:8',
            'confirmations' => 'integer',
            'block_number'  => 'integer',
            'raw_data'      => 'array',
        ];
    }
}
