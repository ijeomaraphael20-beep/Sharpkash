import React, { useState } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Zap, Tv, Globe } from 'lucide-react'
import PageHeader from '../../components/common/PageHeader'
import Tabs from '../../components/ui/Tabs'
import ElectricityForm from '../../components/bills/ElectricityForm'
import CableTvForm from '../../components/bills/CableTvForm'
import Select from '../../components/ui/Select'
import Input from '../../components/ui/Input'
import Button from '../../components/ui/Button'
import Alert from '../../components/ui/Alert'
import Spinner from '../../components/ui/Spinner'
import EmptyState from '../../components/common/EmptyState'
import ErrorMessage from '../../components/common/ErrorMessage'
import CopyButton from '../../components/common/CopyButton'
import TransactionStatus from '../../components/transactions/TransactionStatus'
import billsApi from '../../api/bills'
import { formatCurrency, formatDate } from '../../utils/format'
import { getApiErrorMessage } from '../../utils/errors'
import { toast } from '../../hooks/useToast'

const INTERNET_PACKAGES: Record<string, { id: string; name: string; price: number }[]> = {
  spectranet: [
    { id: 'spec-1', name: 'Spectranet 25GB Monthly', price: 11500 },
    { id: 'spec-2', name: 'Spectranet 60GB Monthly', price: 18500 },
    { id: 'spec-3', name: 'Spectranet Unlimited Gold', price: 29500 },
  ],
  smile: [
    { id: 'sml-1', name: 'Smile 20GB Bigga', price: 9000 },
    { id: 'sml-2', name: 'Smile 50GB Anytime', price: 18000 },
    { id: 'sml-3', name: 'Smile UnlimitedLite', price: 24000 },
  ],
  starlink: [
    { id: 'stl-1', name: 'Starlink Residential Monthly', price: 57000 },
    { id: 'stl-2', name: 'Starlink Roam Regional', price: 78000 },
  ],
}

const BillsPage: React.FC = () => {
  const queryClient = useQueryClient()
  const [activeTab, setActiveTab] = useState('electricity')
  const [isp, setIsp] = useState<'spectranet' | 'smile' | 'starlink'>('spectranet')
  const [accountNumber, setAccountNumber] = useState('')
  const [ispPackage, setIspPackage] = useState(INTERNET_PACKAGES.spectranet[0].id)
  const [ispLoading, setIspLoading] = useState(false)
  const [ispError, setIspError] = useState<string | null>(null)

  const historyQuery = useQuery({
    queryKey: ['bills', 'history'],
    queryFn: async () => {
      const res = await billsApi.getHistory({ page: 1 })
      return res.data.data
    },
  })

  const history = historyQuery.data?.data ?? []
  const selectedIspPkg = INTERNET_PACKAGES[isp].find((p) => p.id === ispPackage) ?? INTERNET_PACKAGES[isp][0]

  const handlePayInternet = async (e: React.FormEvent) => {
    e.preventDefault()
    setIspError(null)
    if (!accountNumber.trim()) {
      const msg = 'Please enter your broadband account/user ID.'
      setIspError(msg)
      toast.warning('Account Required', msg)
      return
    }
    setIspLoading(true)
    try {
      const res = await billsApi.payBill({
        provider_id: isp,
        account_number: accountNumber.trim(),
        package_id: selectedIspPkg.id,
        amount: selectedIspPkg.price,
      })
      queryClient.invalidateQueries({ queryKey: ['wallets'] })
      queryClient.invalidateQueries({ queryKey: ['transactions'] })
      queryClient.invalidateQueries({ queryKey: ['bills', 'history'] })
      toast.success(
        'Internet Bill Submitted',
        res.data.message || `${selectedIspPkg.name} (${res.data.data.status}) for ${accountNumber}.`
      )
      setAccountNumber('')
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Broadband bill payment failed.')
      setIspError(msg)
      toast.error('Payment Failed', msg)
    } finally {
      setIspLoading(false)
    }
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Pay Utility Bills"
        subtitle="Instant electricity tokens, Cable TV bouquets, and broadband renewals"
      />

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div className="lg:col-span-7 bg-white rounded-xl shadow-lg p-6">
          <Tabs
            variant="pill"
            activeTab={activeTab}
            onChange={setActiveTab}
            className="mb-6"
            tabs={[
              { id: 'electricity', label: 'Electricity', icon: <Zap size={16} /> },
              { id: 'cable', label: 'Cable TV', icon: <Tv size={16} /> },
              { id: 'internet', label: 'Internet', icon: <Globe size={16} /> },
            ]}
          />

          {activeTab === 'electricity' && <ElectricityForm onSuccess={() => historyQuery.refetch()} />}
          {activeTab === 'cable' && <CableTvForm onSuccess={() => historyQuery.refetch()} />}
          {activeTab === 'internet' && (
            <form onSubmit={handlePayInternet} className="space-y-5">
              {ispError && <Alert variant="error" message={ispError} onClose={() => setIspError(null)} />}
              <Select
                label="Internet Service Provider"
                value={isp}
                onChange={(e) => {
                  const next = e.target.value as 'spectranet' | 'smile' | 'starlink'
                  setIsp(next)
                  setIspPackage(INTERNET_PACKAGES[next][0].id)
                }}
                options={[
                  { value: 'spectranet', label: 'Spectranet 4G LTE' },
                  { value: 'smile', label: 'Smile Communications' },
                  { value: 'starlink', label: 'Starlink Broadband' },
                ]}
              />
              <Input
                label="Account Number / User ID"
                value={accountNumber}
                onChange={(e) => setAccountNumber(e.target.value)}
                placeholder="e.g. SP-849201"
                required
              />
              <Select
                label="Broadband Package"
                value={ispPackage}
                onChange={(e) => setIspPackage(e.target.value)}
                options={INTERNET_PACKAGES[isp].map((p) => ({
                  value: p.id,
                  label: `${p.name} — ${formatCurrency(p.price, 'NGN')}`,
                }))}
              />
              <Button type="submit" size="lg" fullWidth loading={ispLoading} leftIcon={<Globe size={18} />}>
                Pay {formatCurrency(selectedIspPkg.price, 'NGN')}
              </Button>
            </form>
          )}
        </div>

        <div className="lg:col-span-5 bg-white rounded-xl shadow-lg p-6">
          <h2 className="text-base font-bold text-brand-primary mb-1">Recent Bill Receipts</h2>
          <p className="text-xs text-slate-500 mb-4">Tokens &amp; subscriptions are saved permanently</p>

          {historyQuery.isLoading ? (
            <div className="py-10 flex justify-center"><Spinner size="md" /></div>
          ) : historyQuery.isError ? (
            <ErrorMessage title="Receipts Unavailable" message="Could not fetch your bill payment history." onRetry={() => historyQuery.refetch()} />
          ) : history.length === 0 ? (
            <EmptyState title="No bill payments yet" description="Paid electricity tokens, Cable TV renewals, and broadband receipts appear here." className="py-8" />
          ) : (
            <div className="space-y-3">
              {history.map((item) => (
                <div key={item.id} className="p-4 rounded-xl bg-slate-50 border border-slate-100 space-y-2">
                  <div className="flex items-center justify-between">
                    <div>
                      <p className="text-sm font-bold text-brand-primary">{item.provider} • {(item.category ?? 'Utility').replace('_', ' ')}</p>
                      <p className="text-xs text-slate-500">Acct: {item.account_number}</p>
                    </div>
                    <div className="text-right">
                      <p className="text-sm font-extrabold text-brand-primary">{formatCurrency(item.amount, 'NGN')}</p>
                      <TransactionStatus status={item.status} />
                    </div>
                  </div>
                  {item.token && (
                    <div className="flex items-center justify-between bg-white border border-slate-200 rounded-lg px-3 py-2 text-xs">
                      <span className="font-mono font-bold text-emerald-700">{item.token}</span>
                      <CopyButton text={item.token} successMessage="Meter token copied!" />
                    </div>
                  )}
                  <p className="text-[11px] text-slate-400">{formatDate(item.created_at)}</p>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>
    </div>
  )
}

export default BillsPage
