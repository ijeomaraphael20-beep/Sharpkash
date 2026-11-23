<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReconciliationRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'reference',
        'expected_amount',
        'actual_amount',
        'difference',
        'status',
        'notes',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'expected_amount' => 'decimal:8',
            'actual_amount'   => 'decimal:8',
            'difference'      => 'decimal:8',
            'resolved_at'     => 'datetime',
        ];
    }
}
