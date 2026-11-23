<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\FlightBookingResource;
use App\Models\FlightBooking;
use App\Services\FlightService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FlightController extends Controller
{
    public function __construct(
        protected readonly FlightService $flightService
    ) {}

    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'origin'         => ['required', 'string', 'size:3'],
            'destination'    => ['required', 'string', 'size:3', 'different:origin'],
            'departure_date' => ['required', 'date', 'after_or_equal:today'],
            'return_date'    => ['nullable', 'date', 'after_or_equal:departure_date'],
            'trip_type'      => ['sometimes', 'in:one_way,round_trip,oneway,return,multi_city,multicity'],
            'adults'         => ['sometimes', 'integer', 'min:1', 'max:9'],
            'children'       => ['sometimes', 'integer', 'min:0', 'max:9'],
            'infants'        => ['sometimes', 'integer', 'min:0', 'max:4'],
            'cabin_class'    => ['sometimes', 'in:economy,premium_economy,business,first'],
            'currency'       => ['sometimes', 'string', 'max:10'],
        ]);

        try {
            $results = $this->flightService->search($validated, $request->user(), $request->ip());
            return $this->success($results);
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function book(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'offer_id'                     => ['required_without:flight_id', 'nullable', 'string'],
            'flight_id'                    => ['required_without:offer_id', 'nullable', 'string'],
            'return_flight_id'             => ['nullable', 'string'],
            'search_id'                    => ['nullable', 'integer'],
            'trip_type'                    => ['sometimes', 'string'],
            'origin'                       => ['sometimes', 'string', 'size:3'],
            'destination'                  => ['sometimes', 'string', 'size:3'],
            'departure_date'               => ['sometimes', 'date'],
            'return_date'                  => ['nullable', 'date'],
            'cabin_class'                  => ['sometimes', 'string'],
            'currency'                     => ['sometimes', 'string', 'max:10'],
            'passengers'                   => ['required', 'array', 'min:1'],
            'passengers.*.type'            => ['sometimes', 'in:adult,child,infant'],
            'passengers.*.title'           => ['sometimes', 'string', 'max:10'],
            'passengers.*.first_name'      => ['required', 'string', 'max:100'],
            'passengers.*.last_name'       => ['required', 'string', 'max:100'],
            'passengers.*.date_of_birth'   => ['required', 'date', 'before:today'],
            'passengers.*.gender'          => ['sometimes', 'string'],
            'passengers.*.nationality'     => ['sometimes', 'string', 'max:5'],
            'passengers.*.passport_number' => ['nullable', 'string', 'max:50'],
            'passengers.*.passport_expiry' => ['nullable', 'date'],
            'passengers.*.email'           => ['nullable', 'email'],
            'passengers.*.phone'           => ['nullable', 'string'],
        ]);

        $idempotencyKey = $request->header('X-Idempotency-Key', (string) Str::uuid());

        try {
            $booking = $this->flightService->book($request->user(), $validated, $idempotencyKey);
            return $this->created(new FlightBookingResource($booking), 'Flight booked successfully.');
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function bookings(Request $request): JsonResponse
    {
        $query = FlightBooking::with('passengers')
            ->where('user_id', $request->user()->id)
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $paginator = $query->paginate((int) $request->input('per_page', 15));

        return $this->paginated($paginator, FlightBookingResource::collection($paginator->items()));
    }

    public function booking(Request $request, string $reference): JsonResponse
    {
        $booking = FlightBooking::with('passengers', 'transaction')
            ->where('user_id', $request->user()->id)
            ->where(function ($q) use ($reference) {
                $q->where('pnr', $reference)
                  ->orWhere('uuid', $reference)
                  ->orWhere('provider_reference', $reference);
            })
            ->firstOrFail();

        return $this->success(new FlightBookingResource($booking));
    }

    public function cancel(Request $request, string $reference): JsonResponse
    {
        $booking = FlightBooking::where('user_id', $request->user()->id)
            ->where(function ($q) use ($reference) {
                $q->where('pnr', $reference)
                  ->orWhere('uuid', $reference)
                  ->orWhere('provider_reference', $reference);
            })
            ->firstOrFail();

        try {
            $cancelled = $this->flightService->cancel($booking, $request->user());
            return $this->success(new FlightBookingResource($cancelled), 'Booking cancelled and refund processed.');
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function airports(Request $request): JsonResponse
    {
        $query = (string) $request->input('q', '');
        return $this->success($this->flightService->searchAirports($query));
    }
}
