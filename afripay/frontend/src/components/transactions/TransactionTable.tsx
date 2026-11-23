import React from 'react'
import Table, { type Column } from '../ui/Table'
import TransactionStatus from './TransactionStatus'
import { formatCurrency, formatDate } from '../../utils/format'
import type { Transaction } from '../../types'

interface TransactionTableProps {
  transactions: Transaction[]
  isLoading?: boolean
  currentPage?: number
  totalPages?: number
  onPageChange?: (page: number) => void
  onSelectTransaction?: (tx: Transaction) => void
}

const TransactionTable: React.FC<TransactionTableProps> = ({
  transactions,
  isLoading = false,
  currentPage = 1,
  totalPages = 1,
  onPageChange,
  onSelectTransaction,
}) => {
  const columns: Column<Transaction>[] = [
    {
      key: 'created_at',
      header: 'Date',
      sortable: true,
      render: (val) => (
        <span className="text-xs text-slate-600 whitespace-nowrap">{formatDate(String(val))}</span>
      ),
    },
    {
      key: 'reference',
      header: 'Reference',
      sortable: true,
      render: (val) => <span className="font-mono text-xs text-slate-700">{String(val)}</span>,
    },
    {
      key: 'type',
      header: 'Type',
      sortable: true,
      render: (val) => (
        <span className="capitalize text-xs font-medium px-2.5 py-1 rounded-md bg-slate-100 text-slate-700">
          {String(val).replace('_', ' ')}
        </span>
      ),
    },
    {
      key: 'description',
      header: 'Description',
      render: (val) => <span className="font-medium text-brand-primary">{String(val)}</span>,
    },
    {
      key: 'amount',
      header: 'Amount',
      sortable: true,
      render: (val, row) => {
        const isCredit = row.type === 'deposit' || row.type === 'crypto_sell' || row.type === 'referral'
        return (
          <span className={`font-semibold whitespace-nowrap ${isCredit ? 'text-emerald-600' : 'text-brand-primary'}`}>
            {isCredit ? '+' : '-'}
            {formatCurrency(Number(val), row.currency)}
          </span>
        )
      },
    },
    {
      key: 'status',
      header: 'Status',
      sortable: true,
      render: (val) => <TransactionStatus status={String(val)} />,
    },
  ]

  return (
    <Table
      columns={columns}
      data={transactions}
      keyExtractor={(tx) => tx.id}
      isLoading={isLoading}
      emptyMessage="No transactions match your current filters."
      currentPage={currentPage}
      totalPages={totalPages}
      onPageChange={onPageChange}
      onRowClick={onSelectTransaction}
    />
  )
}

export default TransactionTable
