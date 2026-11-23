import React, { useState } from 'react'
import { useQueryClient } from '@tanstack/react-query'
import { Smartphone, CheckCircle } from 'lucide-react'
import NetworkSelector from './NetworkSelector'
import Input from '../ui/Input'
import Button from '../ui/Button'
import Modal from '../ui/Modal'
import Alert from '../ui/Alert'
import airtimeApi from '../../api/airtime'
import { detectNigerianNetwork, formatCurrency, type TelecomNetwork } from '../../utils/format'
import { getApiErrorMessage } from '../../utils/errors'
import { toast } from '../../hooks/useToast'
import type { AirtimePurchase } from '../../types'

const PRESET_AMOUNTS = [50, 100, 200, 500, 1000]

interface AirtimePurchaseFormProps {
  onSuccess?: (purchase: AirtimePurchase) => void
}

const AirtimePurchaseForm: React.FC<AirtimePurchaseFormProps> = ({ onSuccess }) => {
  const queryClient = useQueryClient()
  const [network, setNetwork] = useState<TelecomNetwork>('mtn')
  const [autoDetected, setAutoDetected] = useState(false)
  const [phone, setPhone] = useState('')
  const [amount, setAmount] = useState('500')
  const [confirmOpen, setConfirmOpen] = useState(false)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState<string | null>(null)

  const handlePhoneChange = (val: string) => {
    setPhone(val)
    const detected = detectNigerianNetwork(val)
    if (detected) {
      setNetwork(detected)
      setAutoDetected(true)
    } else {
      setAutoDetected(false)
    }
  }

  const handleReview = (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    if (phone.replace(/\D/g, '').length < 10) {
      const msg = 'Please enter a valid 11-digit Nigerian phone number.'
      setError(msg)
      toast.error('Invalid Phone Number', msg)
      return
    }
    if (Number(amount) < 50) {
      const msg = 'Minimum airtime purchase is ₦50.'
      setError(msg)
      toast.warning('Minimum Amount', msg)
      return
    }
    setConfirmOpen(true)
  }

  const handleConfirm = async () => {
    setLoading(true)
    setError(null)
    const numAmount = Number(amount)
    try {
      const res = await airtimeApi.purchaseAirtime({ network, phone: phone.trim(), amount: numAmount })
      const record = res.data.data
      queryClient.invalidateQueries({ queryKey: ['wallets'] })
      queryClient.invalidateQueries({ queryKey: ['transactions'] })
      queryClient.invalidateQueries({ queryKey: ['airtime'] })
      toast.success(
        'Airtime Submitted',
        res.data.message ||
          `${formatCurrency(record.amount, 'NGN')} ${record.network.toUpperCase()} airtime (${record.status}) for ${record.phone}.`
      )
      setConfirmOpen(false)
      setPhone('')
      onSuccess?.(record)
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Airtime purchase could not be completed.')
      setError(msg)
      toast.error('Airtime Failed', msg)
      setConfirmOpen(false)
    } finally {
      setLoading(false)
    }
  }

  return (
    <>
      <form onSubmit={handleReview} className="space-y-6">
        {error && <Alert variant="error" message={error} onClose={() => setError(null)} />}

        <NetworkSelector
          selected={network}
          onSelect={(n) => {
            setNetwork(n)
            setAutoDetected(false)
          }}
          autoDetected={autoDetected}
        />

        <Input
          label="Phone Number"
          type="tel"
          leftIcon={<Smartphone size={18} />}
          value={phone}
          onChange={(e) => handlePhoneChange(e.target.value)}
          placeholder="0803 123 4567"
          helperText="Network auto-detects as you type a Nigerian prefix"
          required
        />

        <div>
          <Input
            label="Amount (NGN)"
            type="number"
            min={50}
            max={50000}
            value={amount}
            onChange={(e) => setAmount(e.target.value)}
            placeholder="Enter amount"
            required
          />
          <div className="mt-3 flex flex-wrap gap-2">
            {PRESET_AMOUNTS.map((preset) => (
              <button
                key={preset}
                type="button"
                onClick={() => setAmount(String(preset))}
                className={`px-4 py-2 rounded-lg text-sm font-semibold border transition-all ${
                  Number(amount) === preset
                    ? 'bg-brand-primary text-white border-brand-primary'
                    : 'bg-slate-50 text-brand-primary border-slate-200 hover:border-brand-accent'
                }`}
              >
                ₦{preset.toLocaleString()}
              </button>
            ))}
          </div>
        </div>

        <Button type="submit" size="lg" fullWidth>
          Review &amp; Recharge
        </Button>
      </form>

      <Modal isOpen={confirmOpen} onClose={() => setConfirmOpen(false)} title="Confirm Airtime Recharge" size="sm">
        <div className="space-y-4">
          <div className="bg-slate-50 rounded-xl p-4 space-y-2 text-sm">
            <div className="flex justify-between">
              <span className="text-slate-500">Network</span>
              <span className="font-bold uppercase text-brand-primary">{network}</span>
            </div>
            <div className="flex justify-between">
              <span className="text-slate-500">Phone Number</span>
              <span className="font-semibold text-brand-primary">{phone}</span>
            </div>
            <div className="flex justify-between">
              <span className="text-slate-500">Estimated Cashback (2%)</span>
              <span className="font-semibold text-emerald-600">
                +{formatCurrency(Number(amount) * 0.02, 'NGN')}
              </span>
            </div>
            <div className="flex justify-between pt-2 border-t border-slate-200 font-bold text-base">
              <span>Total Charge</span>
              <span className="text-brand-primary">{formatCurrency(Number(amount), 'NGN')}</span>
            </div>
          </div>

          <div className="flex gap-3">
            <Button variant="ghost" fullWidth onClick={() => setConfirmOpen(false)}>
              Cancel
            </Button>
            <Button fullWidth loading={loading} leftIcon={<CheckCircle size={16} />} onClick={handleConfirm}>
              Confirm Pay
            </Button>
          </div>
        </div>
      </Modal>
    </>
  )
}

export default AirtimePurchaseForm
