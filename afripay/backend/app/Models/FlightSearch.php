<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlightSearch extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'origin',
        'destination',
        'departure_date',
        'return_date',
        'trip_type',
        'adults',
        'children',
        'infants',
        'cabin_class',
        'provider_response',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'departure_date'    => 'date',
            'return_date'       => 'date',
            'adults'            => 'integer',
            'children'          => 'integer',
            'infants'           => 'integer',
            'provider_response' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
