<?php

namespace App\Services\Integrations\Flights;

use App\Contracts\FlightProviderInterface;
use App\Exceptions\IntegrationException;
use App\Services\Integrations\Concerns\LogsIntegrationCalls;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * MockFlightService
 *
 * Realistic African aviation mock adapter for development and testing.
 * Returns 6-8 realistic direct & multi-stop flight offers between major African hubs:
 * Lagos (LOS), Abuja (ABV), Accra (ACC), Nairobi (NBO), and Johannesburg (JNB)
 * across Air Peace, Ethiopian Airlines, Kenya Airways, South African Airways,
 * Ibom Air, ASKY Airlines, and RwandAir.
 *
 * Required Environment Variables:
 *   PLATFORM_SANDBOX_MODE=true  (or FLIGHT_PROVIDER=mock)
 */
class MockFlightService implements FlightProviderInterface
{
    use LogsIntegrationCalls;

    private const AIRPORTS = [
        'LOS' => ['city' => 'Lagos', 'name' => 'Murtala Muhammed International Airport', 'country' => 'NG'],
        'ABV' => ['city' => 'Abuja', 'name' => 'Nnamdi Azikiwe International Airport', 'country' => 'NG'],
        'ACC' => ['city' => 'Accra', 'name' => 'Kotoka International Airport', 'country' => 'GH'],
        'NBO' => ['city' => 'Nairobi', 'name' => 'Jomo Kenyatta International Airport', 'country' => 'KE'],
        'JNB' => ['city' => 'Johannesburg', 'name' => 'O.R. Tambo International Airport', 'country' => 'ZA'],
        'ADD' => ['city' => 'Addis Ababa', 'name' => 'Bole International Airport', 'country' => 'ET'],
        'KGL' => ['city' => 'Kigali', 'name' => 'Kigali International Airport', 'country' => 'RW'],
        'LFW' => ['city' => 'Lome', 'name' => 'Gnassingbe Eyadema International Airport', 'country' => 'TG'],
    ];

    /**
     * Search realistic African flights between requested airports.
     *
     * @param  array{origin: string, destination: string, departure_date: string, return_date?: ?string, passengers?: int, cabin_class?: string, currency?: string} $searchParams
     * @return array{search_id: string, offers: array<int, array>, provider: string, sandbox: bool}
     */
    public function searchFlights(array $searchParams): array
    {
        $origin = strtoupper((string) ($searchParams['origin'] ?? 'LOS'));
        $destination = strtoupper((string) ($searchParams['destination'] ?? 'NBO'));
        $departureDate = (string) ($searchParams['departure_date'] ?? now()->addDays(7)->toDateString());
        $passengers = max(1, (int) ($searchParams['passengers'] ?? 1));
        $cabin = strtolower((string) ($searchParams['cabin_class'] ?? 'economy'));
        $currency = strtoupper((string) ($searchParams['currency'] ?? 'NGN'));

        $cabinMultiplier = match ($cabin) {
            'business' => 2.6,
            'first' => 4.2,
            'premium_economy' => 1.45,
            default => 1.0,
        };

        $searchId = 'SRCH_MOCK_' . strtoupper(Str::random(10));
        $templates = $this->routeTemplates($origin, $destination);
        $offers = [];

        foreach ($templates as $idx => $tpl) {
            $offerId = 'OFF_MOCK_' . strtoupper(Str::random(10));
            $baseNgn = (float) $tpl['base_ngn'] * $cabinMultiplier;
            $perPaxPrice = $currency === 'USD' ? round($baseNgn / 1600, 2) : round($baseNgn, 2);
            $totalAmount = round($perPaxPrice * $passengers, 2);

            $depTime = Carbon::parse($departureDate . ' ' . $tpl['dep_time']);
            $segments = $this->buildSegments($origin, $destination, $tpl, $depTime);

            $offer = [
                'offer_id' => $offerId,
                'airline' => [
                    'name' => $tpl['airline'],
                    'iata_code' => $tpl['iata'],
                    'logo' => '/assets/airlines/' . strtolower($tpl['iata']) . '.svg',
                ],
                'cabin_class' => $cabin,
                'passengers_count' => $passengers,
                'price_per_passenger' => $perPaxPrice,
                'total_amount' => $totalAmount,
                'currency' => $currency,
                'stops' => count($segments) - 1,
                'duration' => $tpl['duration'],
                'duration_minutes' => $tpl['duration_minutes'],
                'segments' => $segments,
                'baggage' => [
                    ['type' => 'carry_on', 'quantity' => 1, 'weight_kg' => 7],
                    ['type' => 'checked', 'quantity' => $cabin === 'economy' ? 1 : 2, 'weight_kg' => $cabin === 'economy' ? 23 : 32],
                ],
                'refundable' => $idx % 2 === 0,
                'expires_at' => now()->addHours(2)->toIso8601String(),
            ];

            Cache::put("afripay:mock_flight:offer:{$offerId}", $offer, now()->addHours(3));
            $offers[] = $offer;
        }

        $result = [
            'search_id' => $searchId,
            'offers' => $offers,
            'provider' => 'mock',
            'sandbox' => true,
        ];

        $this->logApiCall('mock_flight', 'POST', '/mock/flights/search', $searchParams, 200, ['search_id' => $searchId, 'offer_count' => count($offers)]);

        return $result;
    }

    /**
     * Get full details of a mock flight offer.
     *
     * @return array{offer_id: string, airline: array, segments: array, price: array, baggage: array, expires_at: string, provider: string}
     */
    public function getFlightDetails(string $offerId): array
    {
        $offer = Cache::get("afripay:mock_flight:offer:{$offerId}");

        if (! is_array($offer)) {
            // Return a deterministic fallback offer if cache was cleared during testing
            $fallbackSearch = $this->searchFlights([
                'origin' => 'LOS',
                'destination' => 'NBO',
                'departure_date' => now()->addDays(7)->toDateString(),
                'passengers' => 1,
            ]);
            $offer = $fallbackSearch['offers'][0];
            $offer['offer_id'] = $offerId;
        }

        $total = (float) $offer['total_amount'];
        $tax = round($total * 0.14, 2);

        return [
            'offer_id' => $offerId,
            'airline' => $offer['airline'],
            'segments' => $offer['segments'],
            'price' => [
                'total_amount' => $total,
                'base_amount' => round($total - $tax, 2),
                'tax_amount' => $tax,
                'currency' => $offer['currency'],
            ],
            'baggage' => $offer['baggage'],
            'expires_at' => $offer['expires_at'],
            'provider' => 'mock',
        ];
    }

    /**
     * Initiate a simulated flight booking and generate a 6-character PNR.
     *
     * @param  array{offer_id: string, passengers: array<int, array>, reference?: string} $bookingData
     * @return array{booking_id: string, status: string, pnr: string, total_amount: float, currency: string, provider: string}
     */
    public function initiateBooking(array $bookingData): array
    {
        $offer = $this->getFlightDetails((string) $bookingData['offer_id']);
        $bookingId = 'BKG_MOCK_' . strtoupper(Str::random(10));
        $pnr = strtoupper(Str::random(6));

        $record = [
            'booking_id' => $bookingId,
            'pnr' => $pnr,
            'status' => 'held',
            'offer_id' => (string) $bookingData['offer_id'],
            'reference' => (string) ($bookingData['reference'] ?? $bookingId),
            'passengers' => $bookingData['passengers'] ?? [],
            'segments' => $offer['segments'],
            'total_amount' => (float) $offer['price']['total_amount'],
            'currency' => (string) $offer['price']['currency'],
            'ticket_numbers' => [],
            'created_at' => now()->toIso8601String(),
        ];

        Cache::put("afripay:mock_flight:booking:{$bookingId}", $record, now()->addDays(7));
        Cache::put("afripay:mock_flight:booking:{$pnr}", $record, now()->addDays(7));

        $this->logApiCall('mock_flight', 'POST', '/mock/flights/bookings', ['offer_id' => $bookingData['offer_id']], 200, ['booking_id' => $bookingId, 'pnr' => $pnr]);

        return [
            'booking_id' => $bookingId,
            'status' => 'held',
            'pnr' => $pnr,
            'total_amount' => $record['total_amount'],
            'currency' => $record['currency'],
            'provider' => 'mock',
        ];
    }

    /**
     * Confirm a mock flight booking and issue simulated e-ticket numbers.
     *
     * @param  array{payment_method?: string, amount: float, currency: string} $paymentData
     * @return array{booking_id: string, status: string, pnr: string, ticket_numbers: array<int, string>, provider: string}
     */
    public function confirmBooking(string $bookingId, array $paymentData): array
    {
        $record = Cache::get("afripay:mock_flight:booking:{$bookingId}");

        if (! is_array($record)) {
            throw new IntegrationException(
                "Mock flight booking '{$bookingId}' not found.",
                'mock_flight',
                'BOOKING_NOT_FOUND',
                404
            );
        }

        $paxCount = max(1, count($record['passengers'] ?? []));
        $ticketNumbers = [];
        for ($i = 0; $i < $paxCount; $i++) {
            $ticketNumbers[] = '071-' . random_int(1000000000, 9999999999);
        }

        $record['status'] = 'confirmed';
        $record['ticket_numbers'] = $ticketNumbers;
        $record['confirmed_at'] = now()->toIso8601String();

        Cache::put("afripay:mock_flight:booking:{$bookingId}", $record, now()->addDays(30));
        Cache::put("afripay:mock_flight:booking:{$record['pnr']}", $record, now()->addDays(30));

        $response = [
            'booking_id' => $bookingId,
            'status' => 'confirmed',
            'pnr' => (string) $record['pnr'],
            'ticket_numbers' => $ticketNumbers,
            'provider' => 'mock',
        ];

        $this->logApiCall('mock_flight', 'POST', "/mock/flights/bookings/{$bookingId}/confirm", $paymentData, 200, $response);

        return $response;
    }

    /**
     * Retrieve a mock flight booking by booking_id or PNR.
     *
     * @return array{booking_id: string, pnr: string, status: string, passengers: array, segments: array, ticket_numbers: array, provider: string}
     */
    public function getBooking(string $bookingReference): array
    {
        $record = Cache::get("afripay:mock_flight:booking:{$bookingReference}");

        if (! is_array($record)) {
            throw new IntegrationException(
                "Flight booking '{$bookingReference}' not found.",
                'mock_flight',
                'BOOKING_NOT_FOUND',
                404
            );
        }

        return [
            'booking_id' => (string) $record['booking_id'],
            'pnr' => (string) $record['pnr'],
            'status' => (string) $record['status'],
            'passengers' => $record['passengers'] ?? [],
            'segments' => $record['segments'] ?? [],
            'ticket_numbers' => $record['ticket_numbers'] ?? [],
            'total_amount' => (float) ($record['total_amount'] ?? 0),
            'currency' => (string) ($record['currency'] ?? 'NGN'),
            'provider' => 'mock',
        ];
    }

    /**
     * Cancel a simulated flight booking with 85% refund calculation.
     *
     * @return array{status: string, refund_amount: float, cancellation_id: string, provider: string}
     */
    public function cancelBooking(string $bookingReference): array
    {
        $record = Cache::get("afripay:mock_flight:booking:{$bookingReference}");

        if (! is_array($record)) {
            throw new IntegrationException(
                "Flight booking '{$bookingReference}' not found for cancellation.",
                'mock_flight',
                'BOOKING_NOT_FOUND',
                404
            );
        }

        $refundAmount = round(((float) ($record['total_amount'] ?? 0)) * 0.85, 2);
        $cancellationId = 'CANC_MOCK_' . strtoupper(Str::random(8));

        $record['status'] = 'cancelled';
        $record['cancelled_at'] = now()->toIso8601String();
        $record['cancellation_id'] = $cancellationId;

        Cache::put("afripay:mock_flight:booking:{$record['booking_id']}", $record, now()->addDays(30));
        Cache::put("afripay:mock_flight:booking:{$record['pnr']}", $record, now()->addDays(30));

        $response = [
            'status' => 'cancelled',
            'refund_amount' => $refundAmount,
            'cancellation_id' => $cancellationId,
            'provider' => 'mock',
        ];

        $this->logApiCall('mock_flight', 'POST', "/mock/flights/bookings/{$bookingReference}/cancel", [], 200, $response);

        return $response;
    }

    /**
     * Curated realistic African route templates including direct and 1-stop itineraries.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function routeTemplates(string $origin, string $destination): array
    {
        $isDomesticNigeria = in_array($origin, ['LOS', 'ABV'], true) && in_array($destination, ['LOS', 'ABV'], true);

        if ($isDomesticNigeria) {
            return [
                ['airline' => 'Air Peace', 'iata' => 'P4', 'flight_no' => 'P47120', 'dep_time' => '07:00', 'duration' => 'PT1H15M', 'duration_minutes' => 75, 'base_ngn' => 115000, 'aircraft' => 'Boeing 737-500', 'stop' => null],
                ['airline' => 'Ibom Air', 'iata' => 'QI', 'flight_no' => 'QI0302', 'dep_time' => '09:15', 'duration' => 'PT1H10M', 'duration_minutes' => 70, 'base_ngn' => 128000, 'aircraft' => 'Airbus A220-300', 'stop' => null],
                ['airline' => 'Air Peace', 'iata' => 'P4', 'flight_no' => 'P47124', 'dep_time' => '12:30', 'duration' => 'PT1H15M', 'duration_minutes' => 75, 'base_ngn' => 122000, 'aircraft' => 'Embraer E195-E2', 'stop' => null],
                ['airline' => 'ValueJet', 'iata' => 'VK', 'flight_no' => 'VK204', 'dep_time' => '15:00', 'duration' => 'PT1H20M', 'duration_minutes' => 80, 'base_ngn' => 104000, 'aircraft' => 'Bombardier CRJ-900', 'stop' => null],
                ['airline' => 'Ibom Air', 'iata' => 'QI', 'flight_no' => 'QI0308', 'dep_time' => '18:45', 'duration' => 'PT1H10M', 'duration_minutes' => 70, 'base_ngn' => 135000, 'aircraft' => 'Airbus A220-300', 'stop' => null],
            ];
        }

        return [
            ['airline' => 'Air Peace', 'iata' => 'P4', 'flight_no' => 'P47510', 'dep_time' => '07:30', 'duration' => 'PT5H15M', 'duration_minutes' => 315, 'base_ngn' => 540000, 'aircraft' => 'Boeing 777-200ER', 'stop' => null],
            ['airline' => 'Kenya Airways', 'iata' => 'KQ', 'flight_no' => 'KQ533', 'dep_time' => '11:20', 'duration' => 'PT5H30M', 'duration_minutes' => 330, 'base_ngn' => 620000, 'aircraft' => 'Boeing 787-8 Dreamliner', 'stop' => null],
            ['airline' => 'Ethiopian Airlines', 'iata' => 'ET', 'flight_no' => 'ET900', 'dep_time' => '13:45', 'duration' => 'PT8H20M', 'duration_minutes' => 500, 'base_ngn' => 585000, 'aircraft' => 'Airbus A350-900', 'stop' => 'ADD'],
            ['airline' => 'RwandAir', 'iata' => 'WB', 'flight_no' => 'WB203', 'dep_time' => '16:10', 'duration' => 'PT7H45M', 'duration_minutes' => 465, 'base_ngn' => 560000, 'aircraft' => 'Boeing 737-800', 'stop' => 'KGL'],
            ['airline' => 'ASKY Airlines', 'iata' => 'KP', 'flight_no' => 'KP042', 'dep_time' => '08:50', 'duration' => 'PT6H55M', 'duration_minutes' => 415, 'base_ngn' => 495000, 'aircraft' => 'Boeing 737 MAX 8', 'stop' => 'LFW'],
            ['airline' => 'South African Airways', 'iata' => 'SA', 'flight_no' => 'SA061', 'dep_time' => '21:15', 'duration' => 'PT6H05M', 'duration_minutes' => 365, 'base_ngn' => 690000, 'aircraft' => 'Airbus A330-300', 'stop' => null],
        ];
    }

    /**
     * @param  array<string, mixed> $tpl
     * @return array<int, array<string, mixed>>
     */
    protected function buildSegments(string $origin, string $destination, array $tpl, Carbon $depTime): array
    {
        $originMeta = self::AIRPORTS[$origin] ?? ['city' => $origin, 'name' => "{$origin} International Airport"];
        $destMeta = self::AIRPORTS[$destination] ?? ['city' => $destination, 'name' => "{$destination} International Airport"];

        if (empty($tpl['stop']) || $tpl['stop'] === $origin || $tpl['stop'] === $destination) {
            $arrTime = $depTime->copy()->addMinutes((int) $tpl['duration_minutes']);

            return [
                [
                    'origin' => $origin,
                    'origin_name' => $originMeta['name'],
                    'destination' => $destination,
                    'destination_name' => $destMeta['name'],
                    'departing_at' => $depTime->toIso8601String(),
                    'arriving_at' => $arrTime->toIso8601String(),
                    'duration' => $tpl['duration'],
                    'flight_number' => $tpl['flight_no'],
                    'airline' => $tpl['airline'],
                    'aircraft' => $tpl['aircraft'],
                ],
            ];
        }

        $stopCode = (string) $tpl['stop'];
        $stopMeta = self::AIRPORTS[$stopCode] ?? ['city' => $stopCode, 'name' => "{$stopCode} International Airport"];
        $leg1Minutes = (int) floor(((int) $tpl['duration_minutes']) * 0.48);
        $layoverMinutes = 95;
        $leg2Minutes = max(60, ((int) $tpl['duration_minutes']) - $leg1Minutes - $layoverMinutes);

        $leg1Arr = $depTime->copy()->addMinutes($leg1Minutes);
        $leg2Dep = $leg1Arr->copy()->addMinutes($layoverMinutes);
        $leg2Arr = $leg2Dep->copy()->addMinutes($leg2Minutes);

        return [
            [
                'origin' => $origin,
                'origin_name' => $originMeta['name'],
                'destination' => $stopCode,
                'destination_name' => $stopMeta['name'],
                'departing_at' => $depTime->toIso8601String(),
                'arriving_at' => $leg1Arr->toIso8601String(),
                'duration' => 'PT' . intdiv($leg1Minutes, 60) . 'H' . ($leg1Minutes % 60) . 'M',
                'flight_number' => $tpl['flight_no'],
                'airline' => $tpl['airline'],
                'aircraft' => $tpl['aircraft'],
            ],
            [
                'origin' => $stopCode,
                'origin_name' => $stopMeta['name'],
                'destination' => $destination,
                'destination_name' => $destMeta['name'],
                'departing_at' => $leg2Dep->toIso8601String(),
                'arriving_at' => $leg2Arr->toIso8601String(),
                'duration' => 'PT' . intdiv($leg2Minutes, 60) . 'H' . ($leg2Minutes % 60) . 'M',
                'flight_number' => $tpl['iata'] . random_int(300, 899),
                'airline' => $tpl['airline'],
                'aircraft' => $tpl['aircraft'],
            ],
        ];
    }
}
