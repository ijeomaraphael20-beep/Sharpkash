<?php

namespace App\Services;

use App\Contracts\FlightProviderInterface;
use App\Models\FlightBooking;
use App\Models\FlightPassenger;
use App\Models\FlightPayment;
use App\Models\FlightSearch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class FlightService
{
    private const SCALE = 8;

    public function __construct(
        protected readonly FlightProviderInterface $flightProvider,
        protected readonly WalletService $walletService,
        protected readonly TransactionService $transactionService,
        protected readonly LedgerService $ledgerService
    ) {}

    public function search(array $params, ?User $user = null, ?string $ipAddress = null): array
    {
        $adults   = (int) ($params['adults'] ?? 1);
        $children = (int) ($params['children'] ?? 0);
        $infants  = (int) ($params['infants'] ?? 0);

        $providerResult = $this->flightProvider->searchFlights([
            'origin'         => strtoupper($params['origin']),
            'destination'    => strtoupper($params['destination']),
            'departure_date' => $params['departure_date'],
            'return_date'    => $params['return_date'] ?? null,
            'passengers'     => $adults + $children + $infants,
            'cabin_class'    => $params['cabin_class'] ?? 'economy',
            'currency'       => $params['currency'] ?? 'NGN',
        ]);

        $tripType = match ($params['trip_type'] ?? 'one_way') {
            'round_trip', 'return' => 'return',
            'multi_city', 'multicity' => 'multicity',
            default => 'oneway',
        };

        $search = FlightSearch::create([
            'user_id'           => $user?->id,
            'origin'            => strtoupper($params['origin']),
            'destination'       => strtoupper($params['destination']),
            'departure_date'    => $params['departure_date'],
            'return_date'       => $params['return_date'] ?? null,
            'trip_type'         => $tripType,
            'adults'            => $adults,
            'children'          => $children,
            'infants'           => $infants,
            'cabin_class'       => $params['cabin_class'] ?? 'economy',
            'provider_response' => $providerResult,
            'ip_address'        => $ipAddress,
        ]);

        $normalizeOffer = static function (array $offer) use ($params): array {
            $firstSeg = $offer['segments'][0] ?? [];
            $lastSeg  = !empty($offer['segments']) ? $offer['segments'][count($offer['segments']) - 1] : [];
            $airline  = is_array($offer['airline'] ?? null)
                ? ($offer['airline']['name'] ?? 'Airline')
                : (string) ($offer['airline'] ?? 'Airline');
            $airlineCode = is_array($offer['airline'] ?? null)
                ? ($offer['airline']['iata_code'] ?? 'SK')
                : (string) ($offer['airline_code'] ?? 'SK');

            return array_merge($offer, [
                'id'              => $offer['id'] ?? $offer['offer_id'] ?? ('FLT_' . Str::random(8)),
                'airline'         => $airline,
                'airline_code'    => $airlineCode,
                'flight_number'   => $offer['flight_number'] ?? ($firstSeg['flight_number'] ?? ($airlineCode . '101')),
                'origin'          => $offer['origin'] ?? ($firstSeg['origin'] ?? strtoupper($params['origin'])),
                'destination'     => $offer['destination'] ?? ($lastSeg['destination'] ?? strtoupper($params['destination'])),
                'departure_time'  => $offer['departure_time'] ?? ($firstSeg['departing_at'] ?? $firstSeg['departure_time'] ?? now()->toIso8601String()),
                'arrival_time'    => $offer['arrival_time'] ?? ($lastSeg['arriving_at'] ?? $lastSeg['arrival_time'] ?? now()->addHours(2)->toIso8601String()),
                'duration'        => $offer['duration'] ?? '2h 00m',
                'cabin_class'     => $offer['cabin_class'] ?? ($params['cabin_class'] ?? 'economy'),
                'price'           => (float) ($offer['price'] ?? $offer['total_amount'] ?? 0),
                'currency'        => $offer['currency'] ?? ($params['currency'] ?? 'NGN'),
                'available_seats' => (int) ($offer['available_seats'] ?? 9),
                'stops'           => (int) ($offer['stops'] ?? 0),
            ]);
        };

        return [
            'search_id' => $search->id,
            'outbound'  => array_map($normalizeOffer, $providerResult['offers'] ?? []),
            'return'    => array_map($normalizeOffer, $providerResult['return_offers'] ?? []),
        ];
    }

    public function book(User $user, array $data, string $idempotencyKey): FlightBooking
    {
        $offerId     = $data['offer_id'] ?? $data['flight_id'];
        $offerDetail = $this->flightProvider->getFlightDetails($offerId);

        $currency   = strtoupper($data['currency'] ?? ($offerDetail['price']['currency'] ?? 'NGN'));
        $baseAmount = $this->ledgerService->normalizeAmount((string) ($offerDetail['price']['total'] ?? $data['amount'] ?? '150000'));
        $feePct     = (string) config('fintech.fees.flight_pct', 1.5);
        $fee        = bcdiv(bcmul($baseAmount, $feePct, self::SCALE), '100', self::SCALE);
        $totalFare  = bcadd($baseAmount, $fee, self::SCALE);

        $wallet    = $this->walletService->getOrCreateWallet($user, $currency);
        $reference = 'FLT-' . strtoupper(Str::random(12));

        [$tx, $booking] = DB::transaction(function () use ($user, $wallet, $data, $offerDetail, $currency, $baseAmount, $fee, $totalFare, $reference, $idempotencyKey) {
            $tx = $this->transactionService->create([
                'user_id'         => $user->id,
                'type'            => 'flight',
                'status'          => 'processing',
                'amount'          => $baseAmount,
                'fee'             => $fee,
                'net_amount'      => $totalFare,
                'currency_code'   => $currency,
                'description'     => "Flight booking {$reference}",
                'reference'       => $reference,
                'idempotency_key' => $idempotencyKey,
                'from_wallet_id'  => $wallet->id,
                'metadata'        => ['offer_id' => $data['offer_id'] ?? $data['flight_id']],
            ]);

            $this->walletService->debitWallet(
                $wallet,
                $baseAmount,
                $fee,
                $tx,
                "AST-FLT-{$currency}",
                "Flight Settlement Account ({$currency})",
                "Flight booking payment {$reference}"
            );

            $segment = $offerDetail['segments'][0] ?? [];
            $booking = FlightBooking::create([
                'uuid'           => (string) Str::uuid(),
                'user_id'        => $user->id,
                'search_id'      => $data['search_id'] ?? null,
                'trip_type'      => $data['trip_type'] ?? 'one_way',
                'origin'         => strtoupper($data['origin'] ?? ($segment['origin'] ?? 'LOS')),
                'destination'    => strtoupper($data['destination'] ?? ($segment['destination'] ?? 'ABV')),
                'departure_date' => $data['departure_date'] ?? ($segment['departure_date'] ?? now()->addDays(7)->toDateString()),
                'return_date'    => $data['return_date'] ?? null,
                'airline'        => $segment['airline'] ?? ($data['airline'] ?? 'Air Peace'),
                'flight_number'  => $segment['flight_number'] ?? ($data['flight_number'] ?? 'P4-7120'),
                'cabin_class'    => $data['cabin_class'] ?? 'economy',
                'status'         => 'pending',
                'total_amount'   => $totalFare,
                'currency_code'  => $currency,
                'transaction_id' => $tx->id,
            ]);

            foreach ($data['passengers'] as $passenger) {
                FlightPassenger::create([
                    'booking_id'      => $booking->id,
                    'type'            => $passenger['type'] ?? 'adult',
                    'title'           => $passenger['title'] ?? 'Mr',
                    'first_name'      => $passenger['first_name'],
                    'last_name'       => $passenger['last_name'],
                    'date_of_birth'   => $passenger['date_of_birth'],
                    'gender'          => $passenger['gender'] ?? 'male',
                    'nationality'     => strtoupper($passenger['nationality'] ?? 'NG'),
                    'passport_number' => $passenger['passport_number'] ?? null,
                    'passport_expiry' => $passenger['passport_expiry'] ?? null,
                ]);
            }

            FlightPayment::create([
                'booking_id'     => $booking->id,
                'transaction_id' => $tx->id,
                'amount'         => $totalFare,
                'status'         => 'completed',
                'payment_method' => 'wallet',
            ]);

            return [$tx, $booking];
        });

        try {
            $providerPassengers = array_map(fn (array $p) => [
                'title'       => $p['title'] ?? 'Mr',
                'given_name'  => $p['first_name'],
                'family_name' => $p['last_name'],
                'born_on'     => $p['date_of_birth'],
                'email'       => $p['email'] ?? $user->email,
                'phone'       => $p['phone'] ?? ($user->phone ?? '+2348000000000'),
            ], $data['passengers']);

            $initiated = $this->flightProvider->initiateBooking([
                'offer_id'   => $offerId,
                'passengers' => $providerPassengers,
                'reference'  => $reference,
            ]);

            $confirmed = $this->flightProvider->confirmBooking($initiated['booking_id'], [
                'payment_method' => 'balance',
                'amount'         => (float) $baseAmount,
                'currency'       => $currency,
            ]);

            $booking->pnr                = $confirmed['pnr'] ?? strtoupper(Str::random(6));
            $booking->provider_reference = $confirmed['booking_id'] ?? $initiated['booking_id'];
            $booking->provider_response  = $confirmed;
            $booking->status             = 'confirmed';
            $booking->booked_at          = now();
            $booking->save();

            $this->transactionService->complete($tx, $booking->provider_reference, $confirmed);

            return $booking->fresh(['passengers', 'transaction']);
        } catch (\Throwable $e) {
            $tx->status = 'completed';
            $tx->save();
            $this->transactionService->reverse($tx, 'Flight booking provider error: ' . $e->getMessage());
            $this->transactionService->fail($tx, $e->getMessage());

            $booking->status = 'cancelled';
            $booking->save();

            throw new RuntimeException('Flight booking failed and your wallet has been refunded: ' . $e->getMessage(), 0, $e);
        }
    }

    public function cancel(FlightBooking $booking, ?User $actor = null): FlightBooking
    {
        if (!in_array($booking->status, ['pending', 'confirmed'], true)) {
            throw new RuntimeException("Booking cannot be cancelled in status: {$booking->status}");
        }

        $cancelRes = $this->flightProvider->cancelBooking($booking->provider_reference ?? $booking->pnr ?? $booking->uuid);

        return DB::transaction(function () use ($booking, $cancelRes, $actor) {
            if ($booking->transaction && $booking->transaction->status === 'completed') {
                $this->transactionService->reverse($booking->transaction, 'Flight booking cancelled by user', $actor);
            }

            $booking->status            = 'refunded';
            $booking->provider_response = array_merge($booking->provider_response ?? [], ['cancellation' => $cancelRes]);
            $booking->save();

            FlightPayment::where('booking_id', $booking->id)->update(['status' => 'refunded']);

            return $booking->fresh(['passengers', 'transaction']);
        });
    }

    public function searchAirports(string $query): array
    {
        $airports = [
            ['code' => 'LOS', 'name' => 'Murtala Muhammed International Airport', 'city' => 'Lagos', 'country' => 'Nigeria'],
            ['code' => 'ABV', 'name' => 'Nnamdi Azikiwe International Airport', 'city' => 'Abuja', 'country' => 'Nigeria'],
            ['code' => 'PHC', 'name' => 'Port Harcourt International Airport', 'city' => 'Port Harcourt', 'country' => 'Nigeria'],
            ['code' => 'KAN', 'name' => 'Mallam Aminu Kano International Airport', 'city' => 'Kano', 'country' => 'Nigeria'],
            ['code' => 'ACC', 'name' => 'Kotoka International Airport', 'city' => 'Accra', 'country' => 'Ghana'],
            ['code' => 'NBO', 'name' => 'Jomo Kenyatta International Airport', 'city' => 'Nairobi', 'country' => 'Kenya'],
            ['code' => 'JNB', 'name' => 'O.R. Tambo International Airport', 'city' => 'Johannesburg', 'country' => 'South Africa'],
            ['code' => 'CPT', 'name' => 'Cape Town International Airport', 'city' => 'Cape Town', 'country' => 'South Africa'],
            ['code' => 'EBB', 'name' => 'Entebbe International Airport', 'city' => 'Entebbe', 'country' => 'Uganda'],
            ['code' => 'DAR', 'name' => 'Julius Nyerere International Airport', 'city' => 'Dar es Salaam', 'country' => 'Tanzania'],
            ['code' => 'KGL', 'name' => 'Kigali International Airport', 'city' => 'Kigali', 'country' => 'Rwanda'],
            ['code' => 'ADD', 'name' => 'Addis Ababa Bole International Airport', 'city' => 'Addis Ababa', 'country' => 'Ethiopia'],
            ['code' => 'LHR', 'name' => 'London Heathrow Airport', 'city' => 'London', 'country' => 'United Kingdom'],
            ['code' => 'DXB', 'name' => 'Dubai International Airport', 'city' => 'Dubai', 'country' => 'UAE'],
        ];

        $q = strtolower(trim($query));
        if ($q === '') {
            return $airports;
        }

        return array_values(array_filter($airports, function (array $a) use ($q) {
            return str_contains(strtolower($a['code']), $q)
                || str_contains(strtolower($a['name']), $q)
                || str_contains(strtolower($a['city']), $q)
                || str_contains(strtolower($a['country']), $q);
        }));
    }
}
