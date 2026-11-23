<?php

namespace App\Contracts;

/**
 * FlightProviderInterface
 *
 * Contract for flight search and booking provider adapters.
 * Implementations: DuffelFlightService, MockFlightService
 *
 * Required ENV vars:
 *   FLIGHT_PROVIDER=duffel|mock
 *   DUFFEL_API_TOKEN
 *   DUFFEL_ENV=live|test
 */
interface FlightProviderInterface
{
    /**
     * Search for available flights.
     *
     * @param  array{
     *     origin: string,
     *     destination: string,
     *     departure_date: string,
     *     return_date?: string,
     *     passengers: int,
     *     cabin_class?: string,
     *     currency?: string
     * } $searchParams
     * @return array{search_id: string, offers: array<int, array>}
     */
    public function searchFlights(array $searchParams): array;

    /**
     * Get full details of a specific flight offer.
     *
     * @return array{offer_id: string, segments: array, price: array, baggage: array}
     */
    public function getFlightDetails(string $offerId): array;

    /**
     * Initiate (create) a booking for a flight offer.
     *
     * @param  array{
     *     offer_id: string,
     *     passengers: array<int, array{title: string, given_name: string, family_name: string, born_on: string, email: string, phone: string}>,
     *     reference: string
     * } $bookingData
     * @return array{booking_id: string, status: string, pnr?: string, total_amount: float, currency: string}
     */
    public function initiateBooking(array $bookingData): array;

    /**
     * Confirm and pay for a booking.
     *
     * @param  array{payment_method: string, amount: float, currency: string} $paymentData
     * @return array{booking_id: string, status: string, pnr: string, ticket_numbers?: array}
     */
    public function confirmBooking(string $bookingId, array $paymentData): array;

    /**
     * Retrieve a booking by its reference/ID.
     *
     * @return array{booking_id: string, pnr: string, status: string, passengers: array, segments: array}
     */
    public function getBooking(string $bookingReference): array;

    /**
     * Cancel a booking.
     *
     * @return array{status: string, refund_amount?: float, cancellation_id?: string}
     */
    public function cancelBooking(string $bookingReference): array;
}
