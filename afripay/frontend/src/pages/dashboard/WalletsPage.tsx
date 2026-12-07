import React, { useState, useEffect } from 'react'
import { useLocation } from 'react-router-dom'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Download, Plus, ArrowUpRight, ArrowLeftRight } from 'lucide-react'
import PageHeader from '../../components/common/PageHeader'
import WalletCard from '../../components/dashboard/WalletCard'
import EmptyState from '../../components/common/EmptyState'
import ErrorMessage from '../../components/common/ErrorMessage'
import Button from '../../components/ui/Button'
import Modal from '../../components/ui/Modal'
import Input from '../../components/ui/Input'
import Select from '../../components/ui/Select'
import Alert from '../../components/ui/Alert'
import Spinner from '../../components/ui/Spinner'
import TransactionStatus from '../../components/transactions/TransactionStatus'
import { useWallets } from '../../hooks/useWallets'
import { useTransactions } from '../../hooks/useTransactions'
import walletsApi from '../../api/wallets'
import { formatCurrency, formatDate, exportToCsv } from '../../utils/format'
import { getApiErrorMessage } from '../../utils/errors'
import { toast } from '../../hooks/useToast'

const NIGERIAN_BANKS = [
  { value: '044', label: 'Access Bank' },
  { value: '058', label: 'Guaranty Trust Bank (GTBank)' },
  { value: '057', label: 'Zenith Bank' },
  { value: '011', label: 'First Bank of Nigeria' },
  { value: '033', label: 'United Bank for Africa (UBA)' },
  { value: '50211', label: 'Kuda Microfinance Bank' },
  { value: '999992', label: 'OPay Digital Services' },
  { value: '999991', label: 'PalmPay' },
]

const WalletsPage: React.FC = () => {
  const location = useLocation()
  const queryClient = useQueryClient()
  const walletsQuery = useWallets()
  const wallets = walletsQuery.data ?? []

  const [selectedCurrency, setSelectedCurrency] = useState('NGN')
  const [activeModal, setActiveModal] = useState<'fund' | 'withdraw' | 'transfer' | null>(null)
  const [modalError, setModalError] = useState<string | null>(null)
  const [loading, setLoading] = useState(false)

  const txQuery = useTransactions({ currency: selectedCurrency, per_page: 10 })
  const banksQuery = useQuery({
    queryKey: ['bank-accounts'],
    queryFn: async () => {
      const res = await walletsApi.getBankAccounts()
      return res.data.data
    },
  })

  const [fundForm, setFundForm] = useState({ currency: 'NGN', amount: '50000', payment_method: 'bank_transfer' })
  const [withdrawForm, setWithdrawForm] = useState({
    currency: 'NGN',
    amount: '5000',
    bank_account_id: '',
    bank_code: '058',
    account_number: '',
    account_name: '',
  })
  const [useNewBank, setUseNewBank] = useState(false)
  const [transferForm, setTransferForm] = useState({ from_currency: 'NGN', to_currency: 'USD', amount: '15800', recipient: '' })

  useEffect(() => {
    const state = location.state as { action?: 'fund' | 'withdraw' | 'transfer' } | null
    if (state?.action) setActiveModal(state.action)
  }, [location.state])

  useEffect(() => {
    const banks = banksQuery.data ?? []
    if (banks.length > 0 && !withdrawForm.bank_account_id) {
      setWithdrawForm((f) => ({ ...f, bank_account_id: banks[0].id }))
    }
  }, [banksQuery.data, withdrawForm.bank_account_id])

  const openModalFor = (modal: 'fund' | 'withdraw' | 'transfer', currency: string) => {
    setModalError(null)
    setSelectedCurrency(currency)
    setFundForm((f) => ({ ...f, currency }))
    setWithdrawForm((f) => ({ ...f, currency }))
    setTransferForm((f) => ({ ...f, from_currency: currency }))
    setActiveModal(modal)
  }

  const handleFund = async (e: React.FormEvent) => {
    e.preventDefault()
    setModalError(null)
    setLoading(true)
    const amt = Number(fundForm.amount)
    try {
      const res = await walletsApi.fund({
        currency: fundForm.currency,
        amount: amt,
        payment_method: fundForm.payment_method,
      })
      const { reference, payment_link } = res.data.data
      queryClient.invalidateQueries({ queryKey: ['wallets'] })
      queryClient.invalidateQueries({ queryKey: ['transactions'] })
      toast.success(
        'Funding Initiated',
        res.data.message || `Reference ${reference} created. Balance will update upon settlement.`
      )
      if (payment_link) {
        window.open(payment_link, '_blank', 'noopener,noreferrer')
      }
      setActiveModal(null)
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Unable to initiate wallet funding.')
      setModalError(msg)
      toast.error('Funding Failed', msg)
    } finally {
      setLoading(false)
    }
  }

  const handleWithdraw = async (e: React.FormEvent) => {
    e.preventDefault()
    setModalError(null)
    const bankAccountsList = banksQuery.data ?? []
    const enteringBankDirectly = useNewBank || bankAccountsList.length === 0

    if (!enteringBankDirectly && !withdrawForm.bank_account_id) {
      setModalError('Please select a destination bank account.')
      return
    }
    if (enteringBankDirectly && withdrawForm.account_number.replace(/\D/g, '').length !== 10) {
      setModalError('Enter a valid 10-digit NUBAN account number.')
      return
    }

    setLoading(true)
    const amt = Number(withdrawForm.amount)
    try {
      const selectedBank = NIGERIAN_BANKS.find((b) => b.value === withdrawForm.bank_code)
      const res = await walletsApi.withdraw(
        enteringBankDirectly
          ? {
              currency: withdrawForm.currency,
              amount: amt,
              bank_code: withdrawForm.bank_code,
              bank_name: selectedBank?.label ?? 'Nigerian Bank',
              account_number: withdrawForm.account_number.replace(/\D/g, ''),
              account_name: withdrawForm.account_name.trim() || undefined,
            }
          : {
              currency: withdrawForm.currency,
              amount: amt,
              bank_account_id: withdrawForm.bank_account_id,
            }
      )
      const tx = res.data.data
      queryClient.invalidateQueries({ queryKey: ['wallets'] })
      queryClient.invalidateQueries({ queryKey: ['transactions'] })
      queryClient.invalidateQueries({ queryKey: ['bank-accounts'] })
      toast.success(
        'Withdrawal Submitted',
        res.data.message || `Ref ${tx.reference}: ${formatCurrency(tx.amount, tx.currency)} (${tx.status}).`
      )
      setActiveModal(null)
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Withdrawal request failed.')
      setModalError(msg)
      toast.error('Withdrawal Failed', msg)
    } finally {
      setLoading(false)
    }
  }

  const handleTransfer = async (e: React.FormEvent) => {
    e.preventDefault()
    setModalError(null)
    setLoading(true)
    const amt = Number(transferForm.amount)
    try {
      const res = await walletsApi.transfer({
        from_currency: transferForm.from_currency,
        to_currency: transferForm.to_currency,
        amount: amt,
        recipient: transferForm.recipient.trim() || undefined,
      })
      const tx = res.data.data
      queryClient.invalidateQueries({ queryKey: ['wallets'] })
      queryClient.invalidateQueries({ queryKey: ['transactions'] })
      toast.success(
        'Transfer Submitted',
        res.data.message || `Ref ${tx.reference} (${tx.status}).`
      )
      setActiveModal(null)
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Transfer could not be executed.')
      setModalError(msg)
      toast.error('Transfer Failed', msg)
    } finally {
      setLoading(false)
    }
  }

  const walletTxs = txQuery.data?.data ?? []
  const bankAccounts = banksQuery.data ?? []

  const handleDownloadStatement = () => {
    if (walletTxs.length === 0) {
      toast.warning('No Transactions', `There are no ${selectedCurrency} transactions to export yet.`)
      return
    }
    exportToCsv(`SharpKash-${selectedCurrency}-Statement.csv`, walletTxs as unknown as Record<string, unknown>[], [
      { key: 'created_at', header: 'Date' },
      { key: 'reference', header: 'Reference' },
      { key: 'type', header: 'Type' },
      { key: 'description', header: 'Description' },
      { key: 'amount', header: 'Amount' },
      { key: 'currency', header: 'Currency' },
      { key: 'status', header: 'Status' },
    ])
    toast.success('Statement Exported', `Downloaded ${selectedCurrency} wallet statement CSV.`)
  }

  const currencyOptions =
    wallets.length > 0
      ? wallets.map((w) => ({
          value: w.currency,
          label: `${w.currency} — ${formatCurrency(w.available_balance, w.currency)}`,
        }))
      : [
          { value: 'NGN', label: 'NGN Wallet' },
          { value: 'USD', label: 'USD Wallet' },
          { value: 'USDT', label: 'USDT Wallet' },
        ]

  const targetCurrencyOptions = ['NGN', 'USD', 'USDT', 'GBP', 'EUR', 'GHS', 'KES'].map((code) => {
    const existing = wallets.find((w) => w.currency === code)
    return {
      value: code,
      label: existing ? `${code} — ${formatCurrency(existing.available_balance, code)}` : `${code} Wallet`,
    }
  })

  return (
    <div className="space-y-6">
      <PageHeader
        title="Multi-Currency Wallets"
        subtitle="Manage your fiat and crypto balances, fund accounts, and download statements"
        actions={
          <>
            <Button variant="ghost" size="sm" leftIcon={<Download size={16} />} onClick={handleDownloadStatement}>
              Download Statement
            </Button>
            <Button size="sm" leftIcon={<Plus size={16} />} onClick={() => openModalFor('fund', selectedCurrency)}>
              Fund Wallet
            </Button>
          </>
        }
      />

      {/* Wallet Cards Grid */}
      {walletsQuery.isLoading ? (
        <div className="bg-white rounded-xl shadow-lg p-12 flex justify-center">
          <Spinner size="lg" />
        </div>
      ) : walletsQuery.isError ? (
        <ErrorMessage
          title="Unable to Load Wallets"
          message="Could not retrieve your wallets from the ledger."
          onRetry={() => walletsQuery.refetch()}
        />
      ) : wallets.length === 0 ? (
        <div className="bg-white rounded-xl shadow-lg">
          <EmptyState
            title="No Wallets Found"
            description="Your multi-currency wallets will appear here once provisioned."
          />
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {wallets.map((wallet) => (
            <WalletCard
              key={wallet.id}
              wallet={wallet}
              selected={selectedCurrency === wallet.currency}
              onSelect={() => setSelectedCurrency(wallet.currency)}
              onFund={() => openModalFor('fund', wallet.currency)}
              onWithdraw={() => openModalFor('withdraw', wallet.currency)}
              onTransfer={() => openModalFor('transfer', wallet.currency)}
            />
          ))}
        </div>
      )}

      {/* Mini Transaction History for Selected Wallet */}
      <div className="bg-white rounded-xl shadow-lg p-6">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
          <div>
            <h2 className="text-base font-bold text-brand-primary">
              {selectedCurrency} Wallet Activity
            </h2>
            <p className="text-xs text-slate-500">Authoritative debits, credits, and FX conversions</p>
          </div>
          <div className="flex gap-2">
            <Button size="sm" variant="ghost" leftIcon={<ArrowUpRight size={14} />} onClick={() => openModalFor('withdraw', selectedCurrency)}>
              Withdraw
            </Button>
            <Button size="sm" variant="secondary" leftIcon={<ArrowLeftRight size={14} />} onClick={() => openModalFor('transfer', selectedCurrency)}>
              Transfer / Swap
            </Button>
          </div>
        </div>

        {txQuery.isLoading ? (
          <div className="py-10 flex justify-center">
            <Spinner size="md" />
          </div>
        ) : txQuery.isError ? (
          <ErrorMessage
            title="Unable to Load Activity"
            message={`Could not fetch ${selectedCurrency} wallet transactions.`}
            onRetry={() => txQuery.refetch()}
          />
        ) : walletTxs.length === 0 ? (
          <EmptyState
            title={`No ${selectedCurrency} activity yet`}
            description="Transactions for this wallet will appear here once settled."
            className="py-8"
          />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-slate-100 text-left text-xs uppercase text-slate-400">
                  <th className="py-2.5 pr-4">Date</th>
                  <th className="py-2.5 pr-4">Reference</th>
                  <th className="py-2.5 pr-4">Description</th>
                  <th className="py-2.5 pr-4">Amount</th>
                  <th className="py-2.5 text-right">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-50">
                {walletTxs.map((tx) => (
                  <tr key={tx.id} className="hover:bg-slate-50">
                    <td className="py-3 pr-4 text-xs text-slate-500">{formatDate(tx.created_at)}</td>
                    <td className="py-3 pr-4 font-mono text-xs">{tx.reference}</td>
                    <td className="py-3 pr-4 font-medium text-brand-primary">{tx.description}</td>
                    <td className="py-3 pr-4 font-bold text-brand-primary">
                      {formatCurrency(tx.amount, tx.currency)}
                    </td>
                    <td className="py-3 text-right">
                      <TransactionStatus status={tx.status} />
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {/* Fund Wallet Modal */}
      <Modal isOpen={activeModal === 'fund'} onClose={() => setActiveModal(null)} title="Fund Wallet" size="sm">
        <form onSubmit={handleFund} className="space-y-4">
          {modalError && <Alert variant="error" message={modalError} onClose={() => setModalError(null)} />}
          <Select
            label="Wallet Currency"
            value={fundForm.currency}
            onChange={(e) => setFundForm({ ...fundForm, currency: e.target.value })}
            options={currencyOptions}
          />
          <Select
            label="Funding Method"
            value={fundForm.payment_method}
            onChange={(e) => setFundForm({ ...fundForm, payment_method: e.target.value })}
            options={[
              { value: 'bank_transfer', label: 'Instant Bank Transfer (Paystack / Flutterwave)' },
              { value: 'debit_card', label: 'Debit / Credit Card' },
              { value: 'ussd', label: 'Bank USSD' },
            ]}
          />
          <Input
            label="Amount"
            type="number"
            min={100}
            value={fundForm.amount}
            onChange={(e) => setFundForm({ ...fundForm, amount: e.target.value })}
            required
          />
          <Button type="submit" fullWidth loading={loading}>
            Proceed to Fund
          </Button>
        </form>
      </Modal>

      {/* Withdraw Modal */}
      <Modal isOpen={activeModal === 'withdraw'} onClose={() => setActiveModal(null)} title="Withdraw to Bank" size="sm">
        <form onSubmit={handleWithdraw} className="space-y-4">
          {modalError && <Alert variant="error" message={modalError} onClose={() => setModalError(null)} />}
          <Select
            label="Source Wallet"
            value={withdrawForm.currency}
            onChange={(e) => setWithdrawForm({ ...withdrawForm, currency: e.target.value })}
            options={currencyOptions}
          />
          {bankAccounts.length > 0 && !useNewBank ? (
            <div className="space-y-1.5">
              <Select
                label="Destination Bank Account"
                value={withdrawForm.bank_account_id}
                onChange={(e) => setWithdrawForm({ ...withdrawForm, bank_account_id: e.target.value })}
                options={bankAccounts.map((b) => ({
                  value: String(b.id),
                  label: `${b.bank_name} — ${b.account_number} (${b.account_name})`,
                }))}
              />
              <button
                type="button"
                onClick={() => setUseNewBank(true)}
                className="text-xs font-semibold text-brand-accent hover:underline"
              >
                + Withdraw to a different bank account
              </button>
            </div>
          ) : (
            <div className="space-y-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
              <div className="flex items-center justify-between">
                <span className="text-xs font-bold text-brand-primary uppercase">Destination Bank Details</span>
                {bankAccounts.length > 0 && (
                  <button
                    type="button"
                    onClick={() => setUseNewBank(false)}
                    className="text-xs font-semibold text-brand-accent hover:underline"
                  >
                    Use saved bank
                  </button>
                )}
              </div>
              <Select
                label="Bank"
                value={withdrawForm.bank_code}
                onChange={(e) => setWithdrawForm({ ...withdrawForm, bank_code: e.target.value })}
                options={NIGERIAN_BANKS}
              />
              <Input
                label="Account Number (10 digits)"
                value={withdrawForm.account_number}
                onChange={(e) => setWithdrawForm({ ...withdrawForm, account_number: e.target.value })}
                placeholder="0123456789"
                required
              />
              <Input
                label="Account Name (Optional)"
                value={withdrawForm.account_name}
                onChange={(e) => setWithdrawForm({ ...withdrawForm, account_name: e.target.value })}
                placeholder="Recipient full name"
              />
            </div>
          )}
          <Input
            label="Withdrawal Amount"
            type="number"
            min={500}
            value={withdrawForm.amount}
            onChange={(e) => setWithdrawForm({ ...withdrawForm, amount: e.target.value })}
            helperText="Flat ₦50 settlement fee"
            required
          />
          <Button type="submit" fullWidth loading={loading}>
            Confirm Withdrawal
          </Button>
        </form>
      </Modal>

      {/* Transfer / Swap Modal */}
      <Modal isOpen={activeModal === 'transfer'} onClose={() => setActiveModal(null)} title="Transfer or Convert Funds" size="sm">
        <form onSubmit={handleTransfer} className="space-y-4">
          {modalError && <Alert variant="error" message={modalError} onClose={() => setModalError(null)} />}
          <div className="grid grid-cols-2 gap-3">
            <Select
              label="From"
              value={transferForm.from_currency}
              onChange={(e) => setTransferForm({ ...transferForm, from_currency: e.target.value })}
              options={currencyOptions}
            />
            <Select
              label="To"
              value={transferForm.to_currency}
              onChange={(e) => setTransferForm({ ...transferForm, to_currency: e.target.value })}
              options={targetCurrencyOptions}
            />
          </div>
          <Input
            label="Recipient Email / Phone (Leave blank to convert between your own wallets)"
            value={transferForm.recipient}
            onChange={(e) => setTransferForm({ ...transferForm, recipient: e.target.value })}
            placeholder="email@example.com or +23480..."
          />
          <Input
            label="Amount"
            type="number"
            min={1}
            value={transferForm.amount}
            onChange={(e) => setTransferForm({ ...transferForm, amount: e.target.value })}
            required
          />
          <Button type="submit" fullWidth loading={loading}>
            {transferForm.recipient.trim() ? 'Send Transfer' : `Convert ${transferForm.from_currency} → ${transferForm.to_currency}`}
          </Button>
        </form>
      </Modal>
    </div>
  )
}

export default WalletsPage
