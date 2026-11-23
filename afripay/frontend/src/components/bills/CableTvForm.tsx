import React, { useState } from 'react'
import { useQueryClient } from '@tanstack/react-query'
import { Tv, CheckCircle } from 'lucide-react'
import Select from '../ui/Select'
import Input from '../ui/Input'
import Button from '../ui/Button'
import Alert from '../ui/Alert'
import billsApi from '../../api/bills'
import { formatCurrency } from '../../utils/format'
import { getApiErrorMessage } from '../../utils/errors'
import { toast } from '../../hooks/useToast'
import type { BillPayment } from '../../types'

const CABLE_PACKAGES: Record<string, { id: string; name: string; price: number }[]> = {
  dstv: [
    { id: 'dstv-padi', name: 'DStv Padi', price: 3600 },
    { id: 'dstv-yanga', name: 'DStv Yanga', price: 5100 },
    { id: 'dstv-confam', name: 'DStv Confam', price: 9300 },
    { id: 'dstv-compact', name: 'DStv Compact', price: 15700 },
    { id: 'dstv-premium', name: 'DStv Premium', price: 37000 },
  ],
  gotv: [
    { id: 'gotv-smallie', name: 'GOtv Smallie', price: 1575 },
    { id: 'gotv-jinja', name: 'GOtv Jinja', price: 3300 },
    { id: 'gotv-jolli', name: 'GOtv Jolli', price: 4850 },
    { id: 'gotv-max', name: 'GOtv Max', price: 7200 },
    { id: 'gotv-supa', name: 'GOtv Supa+', price: 15700 },
  ],
  startimes: [
    { id: 'st-nova', name: 'StarTimes Nova', price: 1700 },
    { id: 'st-basic', name: 'StarTimes Basic', price: 3300 },
    { id: 'st-smart', name: 'StarTimes Smart', price: 4200 },
    { id: 'st-classic', name: 'StarTimes Classic', price: 5000 },
  ],
}

interface CableTvFormProps {
  onSuccess?: (payment: BillPayment) => void
}

const CableTvForm: React.FC<CableTvFormProps> = ({ onSuccess }) => {
  const queryClient = useQueryClient()
  const [provider, setProvider] = useState<'dstv' | 'gotv' | 'startimes'>('dstv')
  const [smartcard, setSmartcard] = useState('')
  const [packageId, setPackageId] = useState(CABLE_PACKAGES.dstv[2].id)
  const [verifiedName, setVerifiedName] = useState<string | null>(null)
  const [error, setError] = useState<string | null>(null)
  const [verifying, setVerifying] = useState(false)
  const [loading, setLoading] = useState(false)

  const packages = CABLE_PACKAGES[provider]
  const selectedPkg = packages.find((p) => p.id === packageId) ?? packages[0]

  const handleProviderChange = (next: 'dstv' | 'gotv' | 'startimes') => {
    setProvider(next)
    setPackageId(CABLE_PACKAGES[next][0].id)
    setVerifiedName(null)
    setError(null)
  }

  const handleVerify = async () => {
    setError(null)
    if (smartcard.trim().length < 8) {
      const msg = 'Enter a valid smartcard or IUC number.'
      setError(msg)
      toast.warning('Invalid Smartcard', msg)
      return
    }
    setVerifying(true)
    try {
      const res = await billsApi.validateAccount({ provider_id: provider, account_number: smartcard.trim() })
      setVerifiedName(res.data.data.name)
      toast.success('Smartcard Verified', `Account: ${res.data.data.name}`)
    } catch (err) {
      setVerifiedName(null)
      const msg = getApiErrorMessage(err, 'Unable to verify smartcard/IUC number.')
      setError(msg)
      toast.error('Verification Failed', msg)
    } finally {
      setVerifying(false)
    }
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    if (smartcard.trim().length < 8) {
      setError('Please enter your smartcard/IUC number.')
      return
    }
    setLoading(true)
    try {
      const res = await billsApi.payBill({
        provider_id: provider,
        account_number: smartcard.trim(),
        package_id: selectedPkg.id,
        amount: selectedPkg.price,
      })
      const payment = res.data.data
      queryClient.invalidateQueries({ queryKey: ['wallets'] })
      queryClient.invalidateQueries({ queryKey: ['transactions'] })
      queryClient.invalidateQueries({ queryKey: ['bills'] })
      toast.success(
        'Subscription Submitted',
        res.data.message || `${selectedPkg.name} (${payment.status}) for ${payment.account_number}.`
      )
      onSuccess?.(payment)
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Cable TV payment failed.')
      setError(msg)
      toast.error('Payment Failed', msg)
    } finally {
      setLoading(false)
    }
  }

  return (
    <form onSubmit={handleSubmit} className="space-y-5">
      {error && <Alert variant="error" message={error} onClose={() => setError(null)} />}

      <div>
        <label className="block text-sm font-medium text-brand-text mb-1.5">Cable TV Provider</label>
        <div className="grid grid-cols-3 gap-3">
          {([
            { id: 'dstv', label: 'DStv' },
            { id: 'gotv', label: 'GOtv' },
            { id: 'startimes', label: 'StarTimes' },
          ] as const).map((item) => (
            <button
              key={item.id}
              type="button"
              onClick={() => handleProviderChange(item.id)}
              className={`py-3 rounded-xl font-bold text-sm border-2 transition-all ${
                provider === item.id
                  ? 'border-brand-accent bg-emerald-50 text-brand-primary shadow-sm'
                  : 'border-slate-200 text-slate-600 hover:border-slate-300'
              }`}
            >
              {item.label}
            </button>
          ))}
        </div>
      </div>

      <div className="flex flex-col sm:flex-row gap-3 items-end">
        <div className="flex-1 w-full">
          <Input
            label="Smartcard / IUC Number"
            value={smartcard}
            onChange={(e) => {
              setSmartcard(e.target.value)
              setVerifiedName(null)
            }}
            placeholder="e.g. 7028491023"
            required
          />
        </div>
        <Button type="button" variant="secondary" loading={verifying} onClick={handleVerify}>
          Verify Decoder
        </Button>
      </div>

      {verifiedName && (
        <div className="flex items-center gap-2 p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-sm text-emerald-800">
          <CheckCircle size={16} className="text-emerald-600" />
          <span className="font-semibold">{verifiedName}</span>
        </div>
      )}

      <Select
        label="Select Bouquet / Package"
        value={packageId}
        onChange={(e) => setPackageId(e.target.value)}
        options={packages.map((p) => ({
          value: p.id,
          label: `${p.name} — ${formatCurrency(p.price, 'NGN')}`,
        }))}
      />

      <Button type="submit" size="lg" fullWidth loading={loading} leftIcon={<Tv size={18} />}>
        Pay {formatCurrency(selectedPkg.price, 'NGN')}
      </Button>
    </form>
  )
}

export default CableTvForm
