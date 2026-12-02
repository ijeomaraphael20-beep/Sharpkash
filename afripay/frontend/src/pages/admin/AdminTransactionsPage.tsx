import React, { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Download, Search } from 'lucide-react'
import PageHeader from '../../components/common/PageHeader'
import ErrorMessage from '../../components/common/ErrorMessage'
import TransactionTable from '../../components/transactions/TransactionTable'
import TransactionDetail from '../../components/transactions/TransactionDetail'
import Input from '../../components/ui/Input'
import Select from '../../components/ui/Select'
import Button from '../../components/ui/Button'
import adminApi from '../../api/admin'
import { exportToCsv } from '../../utils/format'
import { toast } from '../../hooks/useToast'
import type { Transaction } from '../../types'

const AdminTransactionsPage: React.FC = () => {
  const [page, setPage] = useState(1)
  const [search, setSearch] = useState('')
  const [type, setType] = useState('')
  const [status, setStatus] = useState('')
  const [selectedTx, setSelectedTx] = useState<Transaction | null>(null)

  const txQuery = useQuery({
    queryKey: ['admin', 'transactions', { page, search, type, status }],
    queryFn: async () => {
      const res = await adminApi.getTransactions({
        page,
        search: search || undefined,
        type: type || undefined,
        status: status || undefined,
      })
      return res.data.data
    },
  })

  const transactions = txQuery.data?.data ?? []

  const handleExport = () => {
    if (transactions.length === 0) {
      toast.warning('Nothing to Export', 'No transactions match your current filters.')
      return
    }
    exportToCsv('SharpKash-Admin-Transactions.csv', transactions as unknown as Record<string, unknown>[])
    toast.success('Export Complete', `Exported ${transactions.length} platform transactions.`)
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Platform Transactions"
        subtitle="Monitor all ledger activity across users, currencies, and settlement rails"
        actions={
          <Button size="sm" leftIcon={<Download size={16} />} onClick={handleExport}>
            Export CSV
          </Button>
        }
      />

      <div className="bg-white rounded-xl shadow-lg p-5 grid grid-cols-1 md:grid-cols-4 gap-4">
        <div className="md:col-span-2">
          <Input
            placeholder="Search reference, customer, or description..."
            leftIcon={<Search size={16} />}
            value={search}
            onChange={(e) => {
              setSearch(e.target.value)
              setPage(1)
            }}
          />
        </div>
        <Select
          value={type}
          onChange={(e) => {
            setType(e.target.value)
            setPage(1)
          }}
          placeholder="All Types"
          options={[
            { value: 'deposit', label: 'Deposit' },
            { value: 'withdrawal', label: 'Withdrawal' },
            { value: 'crypto_buy', label: 'Crypto Buy' },
            { value: 'crypto_sell', label: 'Crypto Sell' },
            { value: 'flight', label: 'Flight' },
            { value: 'bill', label: 'Bill Payment' },
          ]}
        />
        <Select
          value={status}
          onChange={(e) => {
            setStatus(e.target.value)
            setPage(1)
          }}
          placeholder="All Statuses"
          options={[
            { value: 'completed', label: 'Completed' },
            { value: 'processing', label: 'Processing' },
            { value: 'pending', label: 'Pending' },
            { value: 'failed', label: 'Failed' },
          ]}
        />
      </div>

      {txQuery.isError ? (
        <ErrorMessage
          title="Unable to Load Platform Transactions"
          message="Could not fetch transactions from the admin ledger endpoint."
          onRetry={() => txQuery.refetch()}
        />
      ) : (
        <div className="bg-white rounded-xl shadow-lg overflow-hidden">
          <TransactionTable
            transactions={transactions}
            isLoading={txQuery.isLoading}
            currentPage={txQuery.data?.current_page ?? page}
            totalPages={txQuery.data?.last_page ?? 1}
            onPageChange={setPage}
            onSelectTransaction={setSelectedTx}
          />
        </div>
      )}

      <TransactionDetail transaction={selectedTx} onClose={() => setSelectedTx(null)} />
    </div>
  )
}

export default AdminTransactionsPage
