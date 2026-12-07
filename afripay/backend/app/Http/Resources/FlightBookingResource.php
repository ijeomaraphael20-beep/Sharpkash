<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FlightBookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $passengerList = $this->whenLoaded('passengers', fn () => $this->passengers->map(fn ($p) => [
            'id'            => $p->id,
            'type'          => $p->type,
            'title'         => $p->title,
            'first_name'    => $p->first_name,
            'last_name'     => $p->last_name,
            'date_of_birth' => $p->date_of_birth?->format('Y-m-d'),
            'gender'        => $p->gender,
            'nationality'   => $p->nationality,
        ])->values()->all(), []);

        return [
            'id'                 => $this->id,
            'uuid'               => $this->uuid,
            'pnr'                => $this->pnr,
            'booking_reference'  => $this->pnr,
            'flight_id'          => trim("{$this->origin} → {$this->destination}" . ($this->flight_number ? " ({$this->flight_number})" : '')),
            'trip_type'          => $this->trip_type,
            'origin'             => $this->origin,
            'destination'        => $this->destination,
            'departure_date'     => $this->departure_date?->format('Y-m-d'),
            'return_date'        => $this->return_date?->format('Y-m-d'),
            'airline'            => $this->airline,
            'flight_number'      => $this->flight_number,
            'cabin_class'        => $this->cabin_class,
            'status'             => $this->status,
            'total_amount'       => (string) $this->total_amount,
            'total_price'        => (string) $this->total_amount,
            'currency_code'      => $this->currency_code,
            'provider_reference' => $this->provider_reference,
            'passengers'         => $passengerList,
            'passenger_details'  => $passengerList,
            'booked_at'          => $this->booked_at?->toIso8601String(),
            'created_at'         => $this->created_at?->toIso8601String(),
        ];
    }
}
