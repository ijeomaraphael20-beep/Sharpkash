<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\FlightBookingResource;
use App\Models\FlightBooking;
use App\Services\FlightService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminFlightController extends Controller
{
    public function __construct(
        protected readonly FlightService $flightService
    ) {}

    public function bookings(Request $request): JsonResponse
    {
        $query = FlightBooking::with('user', 'passengers')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $paginator = $query->paginate((int) $request->input('per_page', 20));

        return $this->paginated($paginator, FlightBookingResource::collection($paginator->items()));
    }

    public function booking(string $reference): JsonResponse
    {
        $booking = FlightBooking::with('user', 'passengers', 'transaction')
            ->where('pnr', $reference)
            ->orWhere('uuid', $reference)
            ->firstOrFail();

        return $this->success(new FlightBookingResource($booking));
    }

    public function cancel(Request $request, string $reference): JsonResponse
    {
        $booking = FlightBooking::where('pnr', $reference)
            ->orWhere('uuid', $reference)
            ->firstOrFail();

        try {
            $cancelled = $this->flightService->cancel($booking, $request->user());
            return $this->success(new FlightBookingResource($cancelled), 'Flight booking cancelled by admin.');
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}
