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

const AdminCryptoPage: React.FC = () => {
  const queryClient = useQueryClient()
  const [busyId, setBusyId] = useState<string | null>(null)

  const ordersQuery = useQuery({
    queryKey: ['admin', 'crypto', 'orders'],
    queryFn: async () => {
      const res = await adminApi.getCryptoOrders({ page: 1 })
      return res.data.data
    },
  })

  const orders = ordersQuery.data?.data ?? []

  const settleOrder = async (id: string, status: 'completed' | 'failed') => {
    setBusyId(id)
    try {
      await adminApi.updateCryptoOrderStatus(id, status)
      queryClient.invalidateQueries({ queryKey: ['admin', 'crypto', 'orders'] })
      toast.success('Order Updated', `Crypto order ${id} marked as ${status}.`)
    } catch (err) {
      toast.error('Update Failed', getApiErrorMessage(err, 'Could not update crypto order status.'))
    } finally {
      setBusyId(null)
    }
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Crypto Orders & Liquidity Desk"
        subtitle="Manage customer BTC, ETH, and USDT buy/sell settlements and blockchain payouts"
      />

      {ordersQuery.isLoading ? (
        <div className="bg-white rounded-xl shadow-lg p-12 flex justify-center"><Spinner size="lg" /></div>
      ) : ordersQuery.isError ? (
        <ErrorMessage title="Crypto Orders Unavailable" message="Could not fetch crypto orders from the backend." onRetry={() => ordersQuery.refetch()} />
      ) : orders.length === 0 ? (
        <div className="bg-white rounded-xl shadow-lg">
          <EmptyState title="No crypto orders found" description="Customer buy, sell, and withdrawal orders will appear here." />
        </div>
      ) : (
        <div className="bg-white rounded-xl shadow-lg overflow-hidden">
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="bg-slate-50 border-b border-slate-100 text-left text-xs uppercase text-slate-500">
                  <th className="px-4 py-3.5">Order ID</th>
                  <th className="px-4 py-3.5">Action</th>
                  <th className="px-4 py-3.5">Quantity</th>
                  <th className="px-4 py-3.5">USD Value</th>
                  <th className="px-4 py-3.5">Date</th>
                  <th className="px-4 py-3.5">Status</th>
                  <th className="px-4 py-3.5 text-right">Controls</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-50">
                {orders.map((ord) => (
                  <tr key={ord.id} className="hover:bg-slate-50">
                    <td className="px-4 py-3.5 font-mono text-xs font-bold">{ord.id}</td>
                    <td className="px-4 py-3.5 uppercase text-xs font-bold">{ord.type} {ord.asset}</td>
                    <td className="px-4 py-3.5 font-mono text-xs">{ord.amount} {ord.asset}</td>
                    <td className="px-4 py-3.5 font-bold text-brand-primary">{formatCurrency(ord.total, 'USD')}</td>
                    <td className="px-4 py-3.5 text-xs text-slate-500">{formatDate(ord.created_at)}</td>
                    <td className="px-4 py-3.5"><TransactionStatus status={ord.status} /></td>
                    <td className="px-4 py-3.5">
                      <div className="flex justify-end gap-1.5">
                        {ord.status !== 'completed' && ord.status !== 'failed' && (
                          <>
                            <Button size="sm" loading={busyId === ord.id} onClick={() => settleOrder(ord.id, 'completed')} title="Settle">
                              <CheckCircle size={14} />
                            </Button>
                            <Button size="sm" variant="danger" loading={busyId === ord.id} onClick={() => settleOrder(ord.id, 'failed')} title="Fail & Refund">
                              <XCircle size={14} />
                            </Button>
                          </>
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

export default AdminCryptoPage
