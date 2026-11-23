<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class FlightBooking extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'user_id',
        'search_id',
        'pnr',
        'trip_type',
        'origin',
        'destination',
        'departure_date',
        'return_date',
        'airline',
        'flight_number',
        'cabin_class',
        'status',
        'total_amount',
        'currency_code',
        'transaction_id',
        'provider_reference',
        'provider_response',
        'booked_at',
    ];

    protected function casts(): array
    {
        return [
            'departure_date'    => 'date',
            'return_date'       => 'date',
            'total_amount'      => 'decimal:8',
            'provider_response' => 'array',
            'booked_at'         => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (FlightBooking $booking) {
            if (empty($booking->uuid)) {
                $booking->uuid = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function search(): BelongsTo
    {
        return $this->belongsTo(FlightSearch::class, 'search_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function passengers(): HasMany
    {
        return $this->hasMany(FlightPassenger::class, 'booking_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FlightPayment::class, 'booking_id');
    }
}
