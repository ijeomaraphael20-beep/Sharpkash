import React, { useState } from 'react'
import { useQueryClient } from '@tanstack/react-query'
import { Zap, CheckCircle } from 'lucide-react'
import Select from '../ui/Select'
import Input from '../ui/Input'
import Button from '../ui/Button'
import Alert from '../ui/Alert'
import billsApi from '../../api/bills'
import { formatCurrency } from '../../utils/format'
import { getApiErrorMessage } from '../../utils/errors'
import { toast } from '../../hooks/useToast'
import type { BillPayment } from '../../types'

const DISCOS = [
  { value: 'ikedc', label: 'Ikeja Electric (IKEDC)' },
  { value: 'ekedc', label: 'Eko Electric (EKEDC)' },
  { value: 'aedc', label: 'Abuja Electricity (AEDC)' },
  { value: 'ibedc', label: 'Ibadan Electricity (IBEDC)' },
  { value: 'phed', label: 'Port Harcourt Electric (PHED)' },
  { value: 'kedco', label: 'Kano Electric (KEDCO)' },
]

interface ElectricityFormProps {
  onSuccess?: (payment: BillPayment) => void
}

const ElectricityForm: React.FC<ElectricityFormProps> = ({ onSuccess }) => {
  const queryClient = useQueryClient()
  const [disco, setDisco] = useState('ikedc')
  const [meterType, setMeterType] = useState<'prepaid' | 'postpaid'>('prepaid')
  const [meterNumber, setMeterNumber] = useState('')
  const [amount, setAmount] = useState('10000')
  const [customerName, setCustomerName] = useState<string | null>(null)
  const [customerAddress, setCustomerAddress] = useState<string | null>(null)
  const [error, setError] = useState<string | null>(null)
  const [validating, setValidating] = useState(false)
  const [paying, setPaying] = useState(false)

  const handleValidate = async () => {
    setError(null)
    if (meterNumber.trim().length < 10) {
      const msg = 'Please enter a valid 11–13 digit meter number.'
      setError(msg)
      toast.warning('Invalid Meter Number', msg)
      return
    }
    setValidating(true)
    try {
      const res = await billsApi.validateAccount({
        provider_id: disco,
        account_number: meterNumber.trim(),
        meter_type: meterType,
      })
      setCustomerName(res.data.data.name)
      setCustomerAddress(res.data.data.address ?? null)
      toast.success('Meter Verified', `Customer: ${res.data.data.name}`)
    } catch (err) {
      setCustomerName(null)
      setCustomerAddress(null)
      const msg = getApiErrorMessage(err, 'Unable to validate meter number with the DISCO.')
      setError(msg)
      toast.error('Validation Failed', msg)
    } finally {
      setValidating(false)
    }
  }

  const handlePay = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    if (!customerName) {
      const msg = 'Please validate your meter number before payment.'
      setError(msg)
      toast.warning('Validate First', msg)
      return
    }
    setPaying(true)
    try {
      const res = await billsApi.payBill({
        provider_id: disco,
        account_number: meterNumber.trim(),
        amount: Number(amount),
        meter_type: meterType,
      })
      const payment = res.data.data
      queryClient.invalidateQueries({ queryKey: ['wallets'] })
      queryClient.invalidateQueries({ queryKey: ['transactions'] })
      queryClient.invalidateQueries({ queryKey: ['bills'] })
      toast.success(
        'Electricity Bill Paid',
        payment.token
          ? `Token: ${payment.token} (${formatCurrency(payment.amount, 'NGN')})`
          : res.data.message || `Payment status: ${payment.status}`
      )
      onSuccess?.(payment)
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Electricity bill payment failed.')
      setError(msg)
      toast.error('Payment Failed', msg)
    } finally {
      setPaying(false)
    }
  }

  return (
    <form onSubmit={handlePay} className="space-y-5">
      {error && <Alert variant="error" message={error} onClose={() => setError(null)} />}

      <Select
        label="Distribution Company (DISCO)"
        value={disco}
        onChange={(e) => {
          setDisco(e.target.value)
          setCustomerName(null)
          setCustomerAddress(null)
        }}
        options={DISCOS}
      />

      <div>
        <label className="block text-sm font-medium text-brand-text mb-1.5">Meter Type</label>
        <div className="grid grid-cols-2 gap-3">
          {(['prepaid', 'postpaid'] as const).map((t) => (
            <button
              key={t}
              type="button"
              onClick={() => {
                setMeterType(t)
                setCustomerName(null)
              }}
              className={`py-2.5 rounded-lg font-semibold text-sm capitalize border-2 transition-all ${
                meterType === t
                  ? 'border-brand-accent bg-emerald-50 text-brand-primary'
                  : 'border-slate-200 text-slate-600 hover:border-slate-300'
              }`}
            >
              {t} Meter
            </button>
          ))}
        </div>
      </div>

      <div className="flex flex-col sm:flex-row gap-3 items-end">
        <div className="flex-1 w-full">
          <Input
            label="Meter Number"
            value={meterNumber}
            onChange={(e) => {
              setMeterNumber(e.target.value)
              setCustomerName(null)
            }}
            placeholder="e.g. 45012345678"
            required
          />
        </div>
        <Button type="button" variant="secondary" loading={validating} onClick={handleValidate}>
          Validate Meter
        </Button>
      </div>

      {customerName && (
        <div className="flex items-center gap-2.5 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-sm text-emerald-800">
          <CheckCircle size={18} className="text-emerald-600 flex-shrink-0" />
          <div>
            <p className="font-bold">{customerName}</p>
            <p className="text-xs text-emerald-700">
              Verified {meterType} meter • {disco.toUpperCase()}
              {customerAddress ? ` • ${customerAddress}` : ''}
            </p>
          </div>
        </div>
      )}

      <Input
        label="Amount (NGN)"
        type="number"
        min={1000}
        value={amount}
        onChange={(e) => setAmount(e.target.value)}
        helperText="Minimum electricity purchase is ₦1,000 (+₦100 convenience fee)"
        required
      />

      <Button type="submit" size="lg" fullWidth loading={paying} leftIcon={<Zap size={18} />}>
        Pay Electricity Bill
      </Button>
    </form>
  )
}

export default ElectricityForm
