<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlightPassenger extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'type',
        'title',
        'first_name',
        'last_name',
        'date_of_birth',
        'gender',
        'nationality',
        'passport_number',
        'passport_expiry',
    ];

    protected $hidden = [
        'passport_number',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth'   => 'date',
            'passport_expiry' => 'date',
            'passport_number' => 'encrypted',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(FlightBooking::class, 'booking_id');
    }
}
