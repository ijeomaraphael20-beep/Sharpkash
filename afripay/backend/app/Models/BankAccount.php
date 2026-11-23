<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BankAccount extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'bank_code',
        'bank_name',
        'account_number',
        'account_name',
        'country_code',
        'is_verified',
        'is_primary',
        'verification_reference',
    ];

    protected function casts(): array
    {
        return [
            'account_number' => 'encrypted',
            'is_verified'    => 'boolean',
            'is_primary'     => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getMaskedAccountNumberAttribute(): string
    {
        $raw = (string) $this->account_number;
        if (strlen($raw) <= 4) {
            return $raw;
        }
        return str_repeat('*', strlen($raw) - 4) . substr($raw, -4);
    }
}
