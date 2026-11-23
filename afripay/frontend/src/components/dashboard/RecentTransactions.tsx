import React from 'react'
import { Link } from 'react-router-dom'
import { ArrowRight } from 'lucide-react'
import TransactionStatus from '../transactions/TransactionStatus'
import EmptyState from '../common/EmptyState'
import Spinner from '../ui/Spinner'
import { formatCurrency, formatDate } from '../../utils/format'
import type { Transaction } from '../../types'

interface RecentTransactionsProps {
  transactions: Transaction[]
  isLoading?: boolean
  onSelect?: (tx: Transaction) => void
}

const RecentTransactions: React.FC<RecentTransactionsProps> = ({
  transactions,
  isLoading = false,
  onSelect,
}) => {
  return (
    <div className="bg-white rounded-xl shadow-lg p-6">
      <div className="flex items-center justify-between mb-4">
        <div>
          <h2 className="text-base font-bold text-brand-primary">Recent Transactions</h2>
          <p className="text-xs text-slate-500">Your latest 5 account activities</p>
        </div>
        <Link
          to="/dashboard/transactions"
          className="inline-flex items-center gap-1 text-xs font-semibold text-brand-accent hover:text-emerald-600 transition-colors"
        >
          View All
          <ArrowRight size={14} />
        </Link>
      </div>

      {isLoading ? (
        <div className="py-10 flex justify-center">
          <Spinner size="lg" />
        </div>
      ) : transactions.length === 0 ? (
        <EmptyState
          title="No transactions yet"
          description="Fund your wallet or make your first transfer to see activity here."
          className="py-8"
        />
      ) : (
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-slate-100 text-left text-xs uppercase text-slate-400">
                <th className="py-2.5 pr-4">Date</th>
                <th className="py-2.5 pr-4">Description</th>
                <th className="py-2.5 pr-4">Type</th>
                <th className="py-2.5 pr-4">Amount</th>
                <th className="py-2.5 text-right">Status</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-50">
              {transactions.slice(0, 5).map((tx) => {
                const isCredit = tx.type === 'deposit' || tx.type === 'crypto_sell' || tx.type === 'referral'
                return (
                  <tr
                    key={tx.id}
                    onClick={() => onSelect?.(tx)}
                    className="hover:bg-slate-50 transition-colors cursor-pointer"
                  >
                    <td className="py-3 pr-4 text-xs text-slate-500 whitespace-nowrap">
                      {formatDate(tx.created_at)}
                    </td>
                    <td className="py-3 pr-4">
                      <p className="font-medium text-brand-primary">{tx.description}</p>
                      <p className="text-[11px] text-slate-400 font-mono">{tx.reference}</p>
                    </td>
                    <td className="py-3 pr-4 capitalize text-xs text-slate-600">
                      {tx.type.replace('_', ' ')}
                    </td>
                    <td
                      className={`py-3 pr-4 font-semibold whitespace-nowrap ${
                        isCredit ? 'text-emerald-600' : 'text-brand-primary'
                      }`}
                    >
                      {isCredit ? '+' : '-'}
                      {formatCurrency(tx.amount, tx.currency)}
                    </td>
                    <td className="py-3 text-right">
                      <TransactionStatus status={tx.status} />
                    </td>
                  </tr>
                )
              })}
            </tbody>
          </table>
        </div>
      )}
    </div>
  )
}

export default RecentTransactions
