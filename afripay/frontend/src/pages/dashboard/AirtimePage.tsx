import React from 'react'
import { useQuery } from '@tanstack/react-query'
import PageHeader from '../../components/common/PageHeader'
import AirtimePurchaseForm from '../../components/airtime/AirtimePurchaseForm'
import TransactionStatus from '../../components/transactions/TransactionStatus'
import EmptyState from '../../components/common/EmptyState'
import ErrorMessage from '../../components/common/ErrorMessage'
import Spinner from '../../components/ui/Spinner'
import airtimeApi from '../../api/airtime'
import { formatCurrency, formatDate } from '../../utils/format'

const AirtimePage: React.FC = () => {
  const historyQuery = useQuery({
    queryKey: ['airtime', 'history'],
    queryFn: async () => {
      const res = await airtimeApi.getHistory({ page: 1 })
      return res.data.data
    },
  })

  const history = historyQuery.data?.data ?? []

  return (
    <div className="space-y-6">
      <PageHeader
        title="Buy Airtime"
        subtitle="Instant VTU recharge across MTN, Airtel, Glo, and 9mobile with 2% cashback"
      />

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div className="lg:col-span-7 bg-white rounded-xl shadow-lg p-6">
          <AirtimePurchaseForm onSuccess={() => historyQuery.refetch()} />
        </div>

        <div className="lg:col-span-5 bg-white rounded-xl shadow-lg p-6">
          <h2 className="text-base font-bold text-brand-primary mb-1">Recent Airtime Purchases</h2>
          <p className="text-xs text-slate-500 mb-4">Your latest mobile recharges</p>

          {historyQuery.isLoading ? (
            <div className="py-10 flex justify-center">
              <Spinner size="md" />
            </div>
          ) : historyQuery.isError ? (
            <ErrorMessage
              title="History Unavailable"
              message="Could not fetch recent airtime purchases."
              onRetry={() => historyQuery.refetch()}
            />
          ) : history.length === 0 ? (
            <EmptyState
              title="No airtime purchases yet"
              description="Completed mobile recharges will appear here."
              className="py-8"
            />
          ) : (
            <div className="space-y-3">
              {history.map((item) => (
                <div
                  key={item.id}
                  className="flex items-center justify-between p-3.5 rounded-xl bg-slate-50 border border-slate-100"
                >
                  <div>
                    <p className="text-sm font-bold text-brand-primary">
                      {item.network} • {item.phone}
                    </p>
                    <p className="text-xs text-slate-500">{formatDate(item.created_at)}</p>
                  </div>
                  <div className="text-right">
                    <p className="text-sm font-extrabold text-brand-primary">
                      {formatCurrency(item.amount, 'NGN')}
                    </p>
                    <TransactionStatus status={item.status} />
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>
    </div>
  )
}

export default AirtimePage
