import React, { useState } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { CheckCircle, XCircle } from 'lucide-react'
import PageHeader from '../../components/common/PageHeader'
import EmptyState from '../../components/common/EmptyState'
import ErrorMessage from '../../components/common/ErrorMessage'
import TransactionStatus from '../../components/transactions/TransactionStatus'
import Button from '../../components/ui/Button'
import Spinner from '../../components/ui/Spinner'
import adminApi from '../../api/admin'
import { formatCurrency, formatDate } from '../../utils/format'
import { getApiErrorMessage } from '../../utils/errors'
import { toast } from '../../hooks/useToast'

const AdminFlightsPage: React.FC = () => {
  const queryClient = useQueryClient()
  const [busyId, setBusyId] = useState<string | null>(null)

  const flightsQuery = useQuery({
    queryKey: ['admin', 'flights', 'bookings'],
    queryFn: async () => {
      const res = await adminApi.getFlightBookings({ page: 1 })
      return res.data.data
    },
  })

  const bookings = flightsQuery.data?.data ?? []

  const updateStatus = async (id: string, status: 'confirmed' | 'cancelled') => {
    setBusyId(id)
    try {
      await adminApi.updateFlightBookingStatus(id, status)
      queryClient.invalidateQueries({ queryKey: ['admin', 'flights', 'bookings'] })
      toast.success('Booking Updated', `Flight booking marked as ${status}.`)
    } catch (err) {
      toast.error('Update Failed', getApiErrorMessage(err, 'Could not update flight booking status.'))
    } finally {
      setBusyId(null)
    }
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Flight Bookings Management"
        subtitle="Manage GDS ticket issuance, PNR confirmations, and customer cancellations"
      />

      {flightsQuery.isLoading ? (
        <div className="bg-white rounded-xl shadow-lg p-12 flex justify-center"><Spinner size="lg" /></div>
      ) : flightsQuery.isError ? (
        <ErrorMessage title="Bookings Unavailable" message="Could not fetch flight bookings from the backend." onRetry={() => flightsQuery.refetch()} />
      ) : bookings.length === 0 ? (
        <div className="bg-white rounded-xl shadow-lg">
          <EmptyState title="No flight bookings yet" description="Customer flight reservations will appear here once booked." />
        </div>
      ) : (
        <div className="bg-white rounded-xl shadow-lg overflow-hidden">
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="bg-slate-50 border-b border-slate-100 text-left text-xs uppercase text-slate-500">
                  <th className="px-4 py-3.5">PNR</th>
                  <th className="px-4 py-3.5">Passengers</th>
                  <th className="px-4 py-3.5">Flight</th>
                  <th className="px-4 py-3.5">Fare</th>
                  <th className="px-4 py-3.5">Booked</th>
                  <th className="px-4 py-3.5">Status</th>
                  <th className="px-4 py-3.5 text-right">Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-50">
                {bookings.map((b) => (
                  <tr key={b.id} className="hover:bg-slate-50">
                    <td className="px-4 py-3.5 font-mono text-xs font-bold text-brand-primary">{b.booking_reference}</td>
                    <td className="px-4 py-3.5 text-xs text-slate-700">
                      {b.passenger_details.map((p) => `${p.first_name} ${p.last_name}`).join(', ')}
                    </td>
                    <td className="px-4 py-3.5 font-semibold">{b.flight_id}</td>
                    <td className="px-4 py-3.5 font-bold text-brand-primary">{formatCurrency(b.total_price, 'NGN')}</td>
                    <td className="px-4 py-3.5 text-xs text-slate-500">{formatDate(b.created_at, false)}</td>
                    <td className="px-4 py-3.5"><TransactionStatus status={b.status} /></td>
                    <td className="px-4 py-3.5">
                      <div className="flex justify-end gap-1.5">
                        {b.status === 'pending' && (
                          <Button size="sm" loading={busyId === b.id} onClick={() => updateStatus(b.id, 'confirmed')} title="Confirm Ticket">
                            <CheckCircle size={14} />
                          </Button>
                        )}
                        {b.status !== 'cancelled' && (
                          <Button size="sm" variant="danger" loading={busyId === b.id} onClick={() => updateStatus(b.id, 'cancelled')} title="Cancel">
                            <XCircle size={14} />
                          </Button>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}
    </div>
  )
}

export default AdminFlightsPage
