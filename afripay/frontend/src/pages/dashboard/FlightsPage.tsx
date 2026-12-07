import React, { useState } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { CheckCircle, Plane, CreditCard } from 'lucide-react'
import PageHeader from '../../components/common/PageHeader'
import FlightSearchForm from '../../components/flights/FlightSearchForm'
import FlightResultCard from '../../components/flights/FlightResultCard'
import PassengerForm from '../../components/flights/PassengerForm'
import EmptyState from '../../components/common/EmptyState'
import ErrorMessage from '../../components/common/ErrorMessage'
import Button from '../../components/ui/Button'
import Modal from '../../components/ui/Modal'
import Alert from '../../components/ui/Alert'
import Spinner from '../../components/ui/Spinner'
import TransactionStatus from '../../components/transactions/TransactionStatus'
import flightsApi, { type FlightSearchParams } from '../../api/flights'
import { formatCurrency, formatDate } from '../../utils/format'
import { getApiErrorMessage } from '../../utils/errors'
import { toast } from '../../hooks/useToast'
import type { Flight, Passenger } from '../../types'

const FlightsPage: React.FC = () => {
  const queryClient = useQueryClient()
  const [searching, setSearching] = useState(false)
  const [searchError, setSearchError] = useState<string | null>(null)
  const [results, setResults] = useState<Flight[]>([])
  const [hasSearched, setHasSearched] = useState(false)
  const [selectedFlight, setSelectedFlight] = useState<Flight | null>(null)
  const [bookingStep, setBookingStep] = useState<'passengers' | 'review' | 'confirmed'>('passengers')
  const [bookingError, setBookingError] = useState<string | null>(null)
  const [passengers, setPassengers] = useState<Passenger[]>([
    { type: 'adult', first_name: '', last_name: '', date_of_birth: '', passport_number: '', nationality: 'NG' },
  ])
  const [bookingRef, setBookingRef] = useState('')
  const [paying, setPaying] = useState(false)

  const bookingsQuery = useQuery({
    queryKey: ['flights', 'bookings'],
    queryFn: async () => {
      const res = await flightsApi.getMyBookings({ page: 1 })
      return res.data.data
    },
  })

  const bookings = bookingsQuery.data?.data ?? []

  const handleSearch = async (params: FlightSearchParams) => {
    setSearching(true)
    setSearchError(null)
    setHasSearched(true)
    try {
      const res = await flightsApi.search(params)
      setResults(res.data.data.outbound ?? [])
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Unable to search flights right now. Please try again.')
      setResults([])
      setSearchError(msg)
      toast.error('Flight Search Failed', msg)
    } finally {
      setSearching(false)
    }
  }

  const startBooking = (flight: Flight) => {
    setBookingError(null)
    setSelectedFlight(flight)
    setBookingStep('passengers')
  }

  const handlePassengerChange = (idx: number, updated: Passenger) => {
    setPassengers((prev) => prev.map((p, i) => (i === idx ? updated : p)))
  }

  const handleConfirmPayment = async () => {
    if (!selectedFlight) return
    setPaying(true)
    setBookingError(null)
    try {
      const res = await flightsApi.book({ flight_id: selectedFlight.id, passengers })
      const confirmed = res.data.data
      setBookingRef(confirmed.booking_reference)
      setBookingStep('confirmed')
      queryClient.invalidateQueries({ queryKey: ['wallets'] })
      queryClient.invalidateQueries({ queryKey: ['transactions'] })
      queryClient.invalidateQueries({ queryKey: ['flights', 'bookings'] })
      toast.success(
        'Flight Booked!',
        res.data.message || `Booking reference ${confirmed.booking_reference} (${confirmed.status}).`
      )
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Flight booking and payment could not be completed.')
      setBookingError(msg)
      toast.error('Booking Failed', msg)
    } finally {
      setPaying(false)
    }
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Flight Booking"
        subtitle="Book domestic, pan-African, and international flights directly from your SharpKash wallet"
      />

      <FlightSearchForm onSearch={handleSearch} loading={searching} />

      {/* Search Results */}
      {searchError && (
        <Alert variant="error" title="Search Failed" message={searchError} onClose={() => setSearchError(null)} />
      )}

      {hasSearched && !searching && !searchError && (
        <div className="space-y-4">
          <div className="flex items-center justify-between">
            <h2 className="text-base font-bold text-brand-primary">
              Available Flights ({results.length})
            </h2>
            <span className="text-xs text-slate-500">Direct GDS pricing • Zero SharpKash markup</span>
          </div>
          {results.length === 0 ? (
            <div className="bg-white rounded-xl shadow-lg">
              <EmptyState
                title="No flights found for this route"
                description="Try adjusting your travel dates, cabin class, or departure airport."
              />
            </div>
          ) : (
            results.map((flight) => (
              <FlightResultCard key={flight.id} flight={flight} onSelect={startBooking} />
            ))
          )}
        </div>
      )}

      {/* My Bookings Table */}
      <div className="bg-white rounded-xl shadow-lg p-6">
        <h2 className="text-base font-bold text-brand-primary mb-1">My Flight Bookings</h2>
        <p className="text-xs text-slate-500 mb-4">Manage active PNRs and e-tickets</p>

        {bookingsQuery.isLoading ? (
          <div className="py-10 flex justify-center">
            <Spinner size="md" />
          </div>
        ) : bookingsQuery.isError ? (
          <ErrorMessage
            title="Unable to Load Bookings"
            message="Could not fetch your flight bookings."
            onRetry={() => bookingsQuery.refetch()}
          />
        ) : bookings.length === 0 ? (
          <EmptyState
            title="No flight bookings yet"
            description="Search for a flight above to book your next trip with your SharpKash wallet."
            className="py-8"
          />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-slate-100 text-left text-xs uppercase text-slate-400">
                  <th className="py-2.5 pr-4">Booking Ref (PNR)</th>
                  <th className="py-2.5 pr-4">Flight</th>
                  <th className="py-2.5 pr-4">Passengers</th>
                  <th className="py-2.5 pr-4">Total Paid</th>
                  <th className="py-2.5 pr-4">Booked On</th>
                  <th className="py-2.5 text-right">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-50">
                {bookings.map((b) => (
                  <tr key={b.id} className="hover:bg-slate-50">
                    <td className="py-3 pr-4 font-mono text-xs font-bold text-brand-primary">{b.booking_reference}</td>
                    <td className="py-3 pr-4 font-medium text-brand-primary">{b.flight_id}</td>
                    <td className="py-3 pr-4 text-xs text-slate-600">
                      {(b.passenger_details ?? []).map((p) => `${p.first_name} ${p.last_name}`).join(', ') || '—'}
                    </td>
                    <td className="py-3 pr-4 font-bold text-brand-primary">{formatCurrency(b.total_price, 'NGN')}</td>
                    <td className="py-3 pr-4 text-xs text-slate-500">{formatDate(b.created_at)}</td>
                    <td className="py-3 text-right">
                      <TransactionStatus status={b.status} />
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {/* Booking Flow Modal */}
      <Modal
        isOpen={!!selectedFlight}
        onClose={() => setSelectedFlight(null)}
        title={
          bookingStep === 'passengers'
            ? 'Step 1: Passenger Details'
            : bookingStep === 'review'
            ? 'Step 2: Review & Pay'
            : 'Booking Confirmed'
        }
        size="lg"
      >
        {bookingError && <Alert variant="error" message={bookingError} className="mb-4" onClose={() => setBookingError(null)} />}

        {selectedFlight && bookingStep === 'passengers' && (
          <form
            onSubmit={(e) => {
              e.preventDefault()
              setBookingStep('review')
            }}
            className="space-y-5"
          >
            <div className="p-4 bg-brand-primary text-white rounded-xl flex items-center justify-between">
              <div className="flex items-center gap-3">
                <Plane size={20} className="text-brand-accent" />
                <div>
                  <p className="font-bold">
                    {selectedFlight.airline} ({selectedFlight.flight_number})
                  </p>
                  <p className="text-xs text-slate-300">
                    {selectedFlight.origin} {selectedFlight.departure_time} → {selectedFlight.destination} {selectedFlight.arrival_time}
                  </p>
                </div>
              </div>
              <p className="font-extrabold text-brand-accent">
                {formatCurrency(selectedFlight.price, selectedFlight.currency)}
              </p>
            </div>

            {passengers.map((p, idx) => (
              <PassengerForm key={idx} passenger={p} index={idx} onChange={handlePassengerChange} />
            ))}

            <div className="flex justify-end gap-3">
              <Button type="button" variant="ghost" onClick={() => setSelectedFlight(null)}>
                Cancel
              </Button>
              <Button type="submit">Continue to Review</Button>
            </div>
          </form>
        )}

        {selectedFlight && bookingStep === 'review' && (
          <div className="space-y-5">
            <div className="bg-slate-50 rounded-xl p-5 space-y-2.5 text-sm">
              <div className="flex justify-between">
                <span className="text-slate-500">Route</span>
                <span className="font-bold text-brand-primary">
                  {selectedFlight.origin} → {selectedFlight.destination} ({selectedFlight.flight_number})
                </span>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500">Passenger</span>
                <span className="font-semibold text-brand-primary">
                  {passengers[0].first_name} {passengers[0].last_name}
                </span>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500">Payment Method</span>
                <span className="font-semibold text-brand-primary">SharpKash Wallet</span>
              </div>
              <div className="flex justify-between pt-3 border-t border-slate-200 text-base font-extrabold">
                <span>Total Amount</span>
                <span className="text-emerald-600">
                  {formatCurrency(selectedFlight.price * passengers.length, selectedFlight.currency)}
                </span>
              </div>
            </div>

            <div className="flex justify-between gap-3">
              <Button variant="ghost" onClick={() => setBookingStep('passengers')}>
                Back
              </Button>
              <Button loading={paying} leftIcon={<CreditCard size={16} />} onClick={handleConfirmPayment}>
                Pay from Wallet &amp; Issue Ticket
              </Button>
            </div>
          </div>
        )}

        {bookingStep === 'confirmed' && (
          <div className="text-center py-6 space-y-4">
            <div className="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto">
              <CheckCircle size={32} />
            </div>
            <h3 className="text-xl font-bold text-brand-primary">E-Ticket Issued!</h3>
            <p className="text-sm text-slate-600">
              Your booking reference is <strong className="font-mono text-brand-primary">{bookingRef}</strong>.
              Your itinerary and boarding details have been emailed to you.
            </p>
            <Button onClick={() => setSelectedFlight(null)}>Done</Button>
          </div>
        )}
      </Modal>
    </div>
  )
}

export default FlightsPage
