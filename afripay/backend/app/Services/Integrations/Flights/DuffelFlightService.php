<?php

namespace App\Services\Integrations\Flights;

use App\Contracts\FlightProviderInterface;
use App\Exceptions\IntegrationException;
use App\Services\Integrations\Concerns\LogsIntegrationCalls;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * DuffelFlightService
 *
 * Concrete FlightProviderInterface implementation for the Duffel Flights API v2.
 * Supports offer search, offer inspection, order creation, payment confirmation,
 * booking retrieval, and order cancellation with sandbox/test token support.
 *
 * Required Environment Variables:
 *   FLIGHT_PROVIDER=duffel
 *   DUFFEL_API_TOKEN=duffel_live_...
 *   DUFFEL_TEST_API_TOKEN=duffel_test_...
 *   DUFFEL_ENV=live|test
 *   DUFFEL_BASE_URL=https://api.duffel.com
 *   DUFFEL_API_VERSION=v2
 */
class DuffelFlightService implements FlightProviderInterface
{
    use LogsIntegrationCalls;

    private string $baseUrl;

    private string $apiToken;

    private string $apiVersion;

    private bool $sandbox;

    private int $timeout;

    public function __construct()
    {
        $this->sandbox = (bool) config('integrations.flights.duffel.sandbox', config('integrations.sandbox_mode', true));
        $this->baseUrl = rtrim((string) config('integrations.flights.duffel.base_url', 'https://api.duffel.com'), '/');
        $this->apiToken = $this->sandbox
            ? (string) config('integrations.flights.duffel.test_api_token', '')
            : (string) config('integrations.flights.duffel.api_token', '');
        $this->apiVersion = (string) config('integrations.flights.duffel.api_version', 'v2');
        $this->timeout = (int) config('integrations.timeout', 30);
    }

    /**
     * Search for flights via POST /air/offer_requests.
     *
     * @param  array{origin: string, destination: string, departure_date: string, return_date?: ?string, passengers: int, cabin_class?: string, currency?: string} $searchParams
     * @return array{search_id: string, offers: array<int, array>, provider: string, sandbox: bool}
     */
    public function searchFlights(array $searchParams): array
    {
        $slices = [
            [
                'origin' => strtoupper((string) $searchParams['origin']),
                'destination' => strtoupper((string) $searchParams['destination']),
                'departure_date' => (string) $searchParams['departure_date'],
            ],
        ];

        if (! empty($searchParams['return_date'])) {
            $slices[] = [
                'origin' => strtoupper((string) $searchParams['destination']),
                'destination' => strtoupper((string) $searchParams['origin']),
                'departure_date' => (string) $searchParams['return_date'],
            ];
        }

        $passengerCount = max(1, (int) ($searchParams['passengers'] ?? 1));
        $passengers = array_fill(0, $passengerCount, ['type' => 'adult']);

        $payload = [
            'data' => [
                'slices' => $slices,
                'passengers' => $passengers,
                'cabin_class' => strtolower((string) ($searchParams['cabin_class'] ?? 'economy')),
            ],
        ];

        $body = $this->request('POST', '/air/offer_requests?return_offers=true', $payload);
        $data = $body['data'] ?? [];
        $offers = array_map(fn (array $offer): array => $this->transformOffer($offer), $data['offers'] ?? []);

        return [
            'search_id' => (string) ($data['id'] ?? ''),
            'offers' => $offers,
            'provider' => 'duffel',
            'sandbox' => $this->sandbox,
        ];
    }

    /**
     * Retrieve full offer details via GET /air/offers/{id}.
     *
     * @return array{offer_id: string, segments: array, price: array, baggage: array, passengers: array, expires_at: ?string, provider: string}
     */
    public function getFlightDetails(string $offerId): array
    {
        $body = $this->request('GET', '/air/offers/' . rawurlencode($offerId), [
            'return_available_services' => 'true',
        ]);

        $offer = $body['data'] ?? [];
        $transformed = $this->transformOffer($offer);

        return [
            'offer_id' => $transformed['offer_id'],
            'airline' => $transformed['airline'],
            'segments' => $transformed['segments'],
            'price' => [
                'total_amount' => $transformed['total_amount'],
                'base_amount' => (float) ($offer['base_amount'] ?? 0),
                'tax_amount' => (float) ($offer['tax_amount'] ?? 0),
                'currency' => $transformed['currency'],
            ],
            'baggage' => $this->extractBaggage($offer),
            'passengers' => $offer['passengers'] ?? [],
            'conditions' => $offer['conditions'] ?? [],
            'expires_at' => $offer['expires_at'] ?? null,
            'provider' => 'duffel',
        ];
    }

    /**
     * Create a flight order in Duffel (POST /air/orders).
     * Creates a hold order if supported (`type: hold`), or instant order if `instant_pay` is true.
     *
     * @param  array{offer_id: string, passengers: array<int, array>, reference: string, instant_pay?: bool, currency?: string, total_amount?: float} $bookingData
     * @return array{booking_id: string, status: string, pnr: string, total_amount: float, currency: string, provider: string}
     */
    public function initiateBooking(array $bookingData): array
    {
        $offerDetails = $this->getFlightDetails((string) $bookingData['offer_id']);
        $offerPassengerIds = array_column($offerDetails['passengers'] ?? [], 'id');

        $passengers = [];
        foreach ($bookingData['passengers'] as $idx => $pax) {
            $passengers[] = [
                'id' => $pax['id'] ?? ($offerPassengerIds[$idx] ?? 'pas_' . $idx),
                'title' => strtolower((string) ($pax['title'] ?? 'mr')),
                'gender' => strtolower((string) ($pax['gender'] ?? 'm')),
                'given_name' => (string) $pax['given_name'],
                'family_name' => (string) $pax['family_name'],
                'born_on' => (string) $pax['born_on'],
                'email' => (string) $pax['email'],
                'phone_number' => (string) ($pax['phone'] ?? $pax['phone_number'] ?? ''),
            ];
        }

        $totalAmount = (float) ($bookingData['total_amount'] ?? $offerDetails['price']['total_amount']);
        $currency = strtoupper((string) ($bookingData['currency'] ?? $offerDetails['price']['currency'] ?? 'USD'));
        $instantPay = (bool) ($bookingData['instant_pay'] ?? false);

        $orderPayload = [
            'selected_offers' => [(string) $bookingData['offer_id']],
            'passengers' => $passengers,
            'type' => $instantPay ? 'instant' : 'hold',
            'metadata' => [
                'afripay_reference' => (string) ($bookingData['reference'] ?? ''),
            ],
        ];

        if ($instantPay) {
            $orderPayload['payments'] = [
                [
                    'type' => 'balance',
                    'amount' => number_format($totalAmount, 2, '.', ''),
                    'currency' => $currency,
                ],
            ];
        }

        $body = $this->request('POST', '/air/orders', ['data' => $orderPayload]);
        $order = $body['data'] ?? [];

        return [
            'booking_id' => (string) ($order['id'] ?? ''),
            'status' => $instantPay ? 'confirmed' : 'held',
            'pnr' => (string) ($order['booking_reference'] ?? ''),
            'total_amount' => (float) ($order['total_amount'] ?? $totalAmount),
            'currency' => strtoupper((string) ($order['total_currency'] ?? $currency)),
            'payment_required_by' => $order['payment_status']['payment_required_by'] ?? null,
            'provider' => 'duffel',
        ];
    }

    /**
     * Confirm and pay for a held Duffel order via POST /air/payments.
     *
     * @param  array{payment_method?: string, amount: float, currency: string} $paymentData
     * @return array{booking_id: string, status: string, pnr: string, ticket_numbers: array<int, string>, provider: string}
     */
    public function confirmBooking(string $bookingId, array $paymentData): array
    {
        $payload = [
            'data' => [
                'order_id' => $bookingId,
                'payment' => [
                    'type' => 'balance',
                    'amount' => number_format((float) $paymentData['amount'], 2, '.', ''),
                    'currency' => strtoupper((string) ($paymentData['currency'] ?? 'USD')),
                ],
            ],
        ];

        $this->request('POST', '/air/payments', $payload);
        $order = $this->getBooking($bookingId);

        return [
            'booking_id' => $bookingId,
            'status' => 'confirmed',
            'pnr' => $order['pnr'],
            'ticket_numbers' => $order['ticket_numbers'] ?? [],
            'provider' => 'duffel',
        ];
    }

    /**
     * Retrieve a Duffel order via GET /air/orders/{id}.
     *
     * @return array{booking_id: string, pnr: string, status: string, passengers: array, segments: array, ticket_numbers: array, total_amount: float, currency: string, provider: string}
     */
    public function getBooking(string $bookingReference): array
    {
        $body = $this->request('GET', '/air/orders/' . rawurlencode($bookingReference));
        $order = $body['data'] ?? [];

        $segments = [];
        foreach ($order['slices'] ?? [] as $slice) {
            foreach ($slice['segments'] ?? [] as $segment) {
                $segments[] = $this->transformSegment($segment);
            }
        }

        $ticketNumbers = array_values(array_filter(array_map(
            static fn (array $doc): ?string => $doc['unique_identifier'] ?? null,
            $order['documents'] ?? []
        )));

        $awaitingPayment = (bool) ($order['payment_status']['awaiting_payment'] ?? false);
        $cancelledAt = $order['cancelled_at'] ?? null;

        $status = $cancelledAt !== null
            ? 'cancelled'
            : ($awaitingPayment ? 'held' : 'confirmed');

        return [
            'booking_id' => (string) ($order['id'] ?? $bookingReference),
            'pnr' => (string) ($order['booking_reference'] ?? ''),
            'status' => $status,
            'passengers' => $order['passengers'] ?? [],
            'segments' => $segments,
            'ticket_numbers' => $ticketNumbers,
            'total_amount' => (float) ($order['total_amount'] ?? 0),
            'currency' => strtoupper((string) ($order['total_currency'] ?? 'USD')),
            'provider' => 'duffel',
        ];
    }

    /**
     * Cancel a Duffel order via POST /air/order_cancellations + confirm.
     *
     * @return array{status: string, refund_amount: float, refund_currency: string, cancellation_id: string, provider: string}
     */
    public function cancelBooking(string $bookingReference): array
    {
        $quoteBody = $this->request('POST', '/air/order_cancellations', [
            'data' => ['order_id' => $bookingReference],
        ]);

        $cancellation = $quoteBody['data'] ?? [];
        $cancellationId = (string) ($cancellation['id'] ?? '');

        if ($cancellationId === '') {
            throw new IntegrationException(
                'Duffel did not return a cancellation ID.',
                'duffel',
                'CANCELLATION_FAILED',
                502
            );
        }

        $confirmed = $this->request('POST', '/air/order_cancellations/' . rawurlencode($cancellationId) . '/actions/confirm');
        $confirmedData = $confirmed['data'] ?? $cancellation;

        return [
            'status' => 'cancelled',
            'refund_amount' => (float) ($confirmedData['refund_amount'] ?? 0),
            'refund_currency' => strtoupper((string) ($confirmedData['refund_currency'] ?? 'USD')),
            'cancellation_id' => $cancellationId,
            'provider' => 'duffel',
        ];
    }

    /**
     * Execute an authenticated request against the Duffel API.
     *
     * @param  array<string, mixed> $payload
     * @return array<string, mixed>
     */
    protected function request(string $method, string $endpoint, array $payload = []): array
    {
        if ($this->apiToken === '') {
            throw new IntegrationException(
                'Duffel API token is not configured.',
                'duffel',
                'MISSING_CREDENTIALS',
                500
            );
        }

        $startTime = microtime(true);
        $url = $this->baseUrl . $endpoint;

        try {
            $client = $this->httpClient();

            /** @var Response $response */
            $response = strtoupper($method) === 'GET'
                ? $client->get($url, $payload)
                : $client->send(strtoupper($method), $url, ['json' => $payload]);
        } catch (ConnectionException $e) {
            $durationMs = (microtime(true) - $startTime) * 1000;
            $this->logApiCall('duffel', $method, $endpoint, $payload, 0, ['error' => $e->getMessage()], $durationMs, 'error');

            throw new IntegrationException(
                'Unable to reach Duffel Flights API: ' . $e->getMessage(),
                'duffel',
                'CONNECTION_ERROR',
                503,
                ['endpoint' => $endpoint],
                $e
            );
        }

        $durationMs = (microtime(true) - $startTime) * 1000;
        $statusCode = $response->status();
        $json = $response->json();
        $body = is_array($json) ? $json : ['raw_body' => $response->body()];

        $this->logApiCall('duffel', $method, $endpoint, $payload, $statusCode, $body, $durationMs, $response->successful() ? 'info' : 'error');

        if (! $response->successful()) {
            $firstError = $body['errors'][0] ?? [];
            $message = (string) ($firstError['message'] ?? $firstError['title'] ?? 'Duffel API request failed.');
            $code = (string) ($firstError['code'] ?? 'DUFFEL_ERROR');

            throw new IntegrationException($message, 'duffel', $code, $statusCode, ['endpoint' => $endpoint]);
        }

        return $body;
    }

    protected function httpClient(): PendingRequest
    {
        return Http::withToken($this->apiToken)
            ->withHeaders([
                'Duffel-Version' => $this->apiVersion,
                'Accept' => 'application/json',
            ])
            ->asJson()
            ->timeout($this->timeout)
            ->retry(2, 300, static fn ($e) => $e instanceof ConnectionException, throw: false);
    }

    /**
     * Normalize Duffel offer into SharpKash's unified flight offer schema.
     *
     * @param  array<string, mixed> $offer
     * @return array<string, mixed>
     */
    protected function transformOffer(array $offer): array
    {
        $segments = [];
        $totalStops = 0;

        foreach ($offer['slices'] ?? [] as $slice) {
            $sliceSegments = $slice['segments'] ?? [];
            $totalStops += max(0, count($sliceSegments) - 1);
            foreach ($sliceSegments as $segment) {
                $segments[] = $this->transformSegment($segment);
            }
        }

        $owner = $offer['owner'] ?? [];

        return [
            'offer_id' => (string) ($offer['id'] ?? ''),
            'airline' => [
                'name' => (string) ($owner['name'] ?? ''),
                'iata_code' => (string) ($owner['iata_code'] ?? ''),
                'logo' => $owner['logo_symbol_url'] ?? null,
            ],
            'total_amount' => (float) ($offer['total_amount'] ?? 0),
            'currency' => strtoupper((string) ($offer['total_currency'] ?? 'USD')),
            'stops' => $totalStops,
            'duration' => (string) ($offer['slices'][0]['duration'] ?? ''),
            'segments' => $segments,
            'expires_at' => $offer['expires_at'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed> $segment
     * @return array<string, mixed>
     */
    protected function transformSegment(array $segment): array
    {
        return [
            'origin' => (string) ($segment['origin']['iata_code'] ?? ''),
            'origin_name' => (string) ($segment['origin']['name'] ?? ''),
            'destination' => (string) ($segment['destination']['iata_code'] ?? ''),
            'destination_name' => (string) ($segment['destination']['name'] ?? ''),
            'departing_at' => $segment['departing_at'] ?? null,
            'arriving_at' => $segment['arriving_at'] ?? null,
            'duration' => $segment['duration'] ?? null,
            'flight_number' => trim(((string) ($segment['operating_carrier']['iata_code'] ?? '')) . ((string) ($segment['operating_carrier_flight_number'] ?? ''))),
            'airline' => (string) ($segment['operating_carrier']['name'] ?? ''),
            'aircraft' => $segment['aircraft']['name'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed> $offer
     * @return array<int, array<string, mixed>>
     */
    protected function extractBaggage(array $offer): array
    {
        $baggages = [];
        foreach ($offer['slices'] ?? [] as $slice) {
            foreach ($slice['segments'] ?? [] as $segment) {
                foreach ($segment['passengers'] ?? [] as $pax) {
                    foreach ($pax['baggages'] ?? [] as $bag) {
                        $baggages[] = [
                            'type' => (string) ($bag['type'] ?? 'checked'),
                            'quantity' => (int) ($bag['quantity'] ?? 1),
                        ];
                    }
                    break;
                }
                break;
            }
        }

        return $baggages;
    }
}
