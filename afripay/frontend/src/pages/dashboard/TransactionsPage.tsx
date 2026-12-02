import React, { useState } from 'react'
import { Download, Search, RotateCcw } from 'lucide-react'
import PageHeader from '../../components/common/PageHeader'
import TransactionTable from '../../components/transactions/TransactionTable'
import TransactionDetail from '../../components/transactions/TransactionDetail'
import ErrorMessage from '../../components/common/ErrorMessage'
import Input from '../../components/ui/Input'
import Select from '../../components/ui/Select'
import Button from '../../components/ui/Button'
import { useTransactions } from '../../hooks/useTransactions'
import { exportToCsv } from '../../utils/format'
import { toast } from '../../hooks/useToast'
import type { Transaction } from '../../types'

const TransactionsPage: React.FC = () => {
  const [page, setPage] = useState(1)
  const [search, setSearch] = useState('')
  const [type, setType] = useState('')
  const [status, setStatus] = useState('')
  const [currency, setCurrency] = useState('')
  const [dateFrom, setDateFrom] = useState('')
  const [dateTo, setDateTo] = useState('')
  const [selectedTx, setSelectedTx] = useState<Transaction | null>(null)

  const { data, isLoading, isError, refetch } = useTransactions({
    page,
    search: search || undefined,
    type: type || undefined,
    status: status || undefined,
    currency: currency || undefined,
    date_from: dateFrom || undefined,
    date_to: dateTo || undefined,
  })

  const transactions = data?.data ?? []

  const resetFilters = () => {
    setSearch('')
    setType('')
    setStatus('')
    setCurrency('')
    setDateFrom('')
    setDateTo('')
    setPage(1)
  }

  const handleExport = () => {
    if (transactions.length === 0) {
      toast.warning('Nothing to Export', 'No transactions match your current filters.')
      return
    }
    exportToCsv('SharpKash-Transactions.csv', transactions as unknown as Record<string, unknown>[], [
      { key: 'created_at', header: 'Date' },
      { key: 'reference', header: 'Reference' },
      { key: 'type', header: 'Type' },
      { key: 'description', header: 'Description' },
      { key: 'amount', header: 'Amount' },
      { key: 'fee', header: 'Fee' },
      { key: 'currency', header: 'Currency' },
      { key: 'status', header: 'Status' },
    ])
    toast.success('Export Ready', `Exported ${transactions.length} transactions to CSV.`)
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Transactions"
        subtitle="Audit every deposit, withdrawal, crypto trade, flight, and bill payment"
        actions={
          <Button size="sm" leftIcon={<Download size={16} />} onClick={handleExport}>
            Export CSV
          </Button>
        }
      />

      {/* Filter Bar */}
      <div className="bg-white rounded-xl shadow-lg p-5 space-y-4">
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
          <div className="lg:col-span-2">
            <Input
              placeholder="Search reference or description..."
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
              { value: 'transfer', label: 'Transfer' },
              { value: 'crypto_buy', label: 'Crypto Buy' },
              { value: 'crypto_sell', label: 'Crypto Sell' },
              { value: 'flight', label: 'Flight' },
              { value: 'airtime', label: 'Airtime' },
              { value: 'data', label: 'Data' },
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
              { value: 'reversed', label: 'Reversed' },
            ]}
          />
          <Select
            value={currency}
            onChange={(e) => {
              setCurrency(e.target.value)
              setPage(1)
            }}
            placeholder="All Currencies"
            options={[
              { value: 'NGN', label: 'NGN' },
              { value: 'USD', label: 'USD' },
              { value: 'USDT', label: 'USDT' },
              { value: 'BTC', label: 'BTC' },
              { value: 'ETH', label: 'ETH' },
            ]}
          />
          <Button variant="ghost" onClick={resetFilters} leftIcon={<RotateCcw size={15} />}>
            Reset
          </Button>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 pt-1">
          <Input label="From Date" type="date" value={dateFrom} onChange={(e) => setDateFrom(e.target.value)} />
          <Input label="To Date" type="date" value={dateTo} onChange={(e) => setDateTo(e.target.value)} />
        </div>
      </div>

      {/* Table */}
      {isError ? (
        <ErrorMessage
          title="Unable to Load Transactions"
          message="Could not load your transaction history from the server."
          onRetry={() => refetch()}
        />
      ) : (
        <div className="bg-white rounded-xl shadow-lg overflow-hidden">
          <TransactionTable
            transactions={transactions}
            isLoading={isLoading}
            currentPage={data?.current_page ?? page}
            totalPages={data?.last_page ?? 1}
            onPageChange={setPage}
            onSelectTransaction={setSelectedTx}
          />
        </div>
      )}

      <TransactionDetail transaction={selectedTx} onClose={() => setSelectedTx(null)} />
    </div>
  )
}

export default TransactionsPage
