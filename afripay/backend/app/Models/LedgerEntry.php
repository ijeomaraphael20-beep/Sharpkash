<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use RuntimeException;

class LedgerEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'transaction_id',
        'ledger_account_id',
        'type',
        'amount',
        'balance_after',
        'description',
        'reference',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount'        => 'decimal:8',
            'balance_after' => 'decimal:8',
            'metadata'      => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (LedgerEntry $entry) {
            if (empty($entry->uuid)) {
                $entry->uuid = (string) Str::uuid();
            }
        });

        // Enforce strict double-entry immutability
        static::updating(function () {
            throw new RuntimeException('Ledger entries are immutable and cannot be updated. Create a reversal entry instead.');
        });

        static::deleting(function () {
            throw new RuntimeException('Ledger entries are immutable and cannot be deleted.');
        });
    }

    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
