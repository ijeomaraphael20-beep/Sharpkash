import React, { useState } from 'react'
import { useQueryClient } from '@tanstack/react-query'
import Button from '../ui/Button'
import Input from '../ui/Input'
import Select from '../ui/Select'
import Alert from '../ui/Alert'
import cryptoApi from '../../api/crypto'
import { getApiErrorMessage } from '../../utils/errors'
import { toast } from '../../hooks/useToast'
import type { CryptoOrder } from '../../types'

const NETWORK_FEES: Record<string, number> = {
  TRC20: 1.0,
  BEP20: 0.8,
  ERC20: 8.5,
}

interface UsdtWithdrawFormProps {
  availableUsdt?: number
  onSuccess?: (order: CryptoOrder) => void
}

const UsdtWithdrawForm: React.FC<UsdtWithdrawFormProps> = ({
  availableUsdt,
  onSuccess,
}) => {
  const queryClient = useQueryClient()
  const [network, setNetwork] = useState<'TRC20' | 'ERC20' | 'BEP20'>('TRC20')
  const [address, setAddress] = useState('')
  const [amount, setAmount] = useState('')
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState<string | null>(null)

  const parsedAmount = Math.max(0, Number(amount) || 0)
  const fee = NETWORK_FEES[network]
  const netReceived = Math.max(0, parsedAmount - fee)

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    if (!address.trim() || address.trim().length < 20) {
      const msg = 'Please provide a valid wallet address.'
      setError(msg)
      toast.error('Invalid Address', msg)
      return
    }
    if (parsedAmount <= fee) {
      const msg = `Amount must exceed the ${fee} USDT network fee.`
      setError(msg)
      toast.warning('Amount Too Low', msg)
      return
    }
    setLoading(true)
    try {
      const res = await cryptoApi.withdraw({
        asset: 'USDT',
        amount: parsedAmount,
        address: address.trim(),
        network,
      })
      const order = res.data.data
      queryClient.invalidateQueries({ queryKey: ['wallets'] })
      queryClient.invalidateQueries({ queryKey: ['transactions'] })
      queryClient.invalidateQueries({ queryKey: ['crypto'] })
      toast.success(
        'Withdrawal Submitted',
        res.data.message || `${netReceived.toFixed(2)} USDT submitted on ${network} (${order.status}).`
      )
      setAddress('')
      setAmount('')
      onSuccess?.(order)
    } catch (err) {
      const msg = getApiErrorMessage(err, 'USDT withdrawal could not be processed.')
      setError(msg)
      toast.error('Withdrawal Failed', msg)
    } finally {
      setLoading(false)
    }
  }

  return (
    <form onSubmit={handleSubmit} className="space-y-4">
      {error && <Alert variant="error" message={error} onClose={() => setError(null)} />}

      <Select
        label="Withdrawal Network"
        value={network}
        onChange={(e) => setNetwork(e.target.value as 'TRC20' | 'ERC20' | 'BEP20')}
        options={[
          { value: 'TRC20', label: 'TRON (TRC20) — Fee: 1.00 USDT' },
          { value: 'BEP20', label: 'BNB Smart Chain (BEP20) — Fee: 0.80 USDT' },
          { value: 'ERC20', label: 'Ethereum (ERC20) — Fee: 8.50 USDT' },
        ]}
      />

      <Input
        label="Recipient Wallet Address"
        value={address}
        onChange={(e) => setAddress(e.target.value)}
        placeholder={network === 'TRC20' ? 'T...' : '0x...'}
        required
      />

      <Input
        label="Amount (USDT)"
        type="number"
        step="any"
        min={10}
        value={amount}
        onChange={(e) => setAmount(e.target.value)}
        placeholder="e.g. 100"
        helperText={
          availableUsdt !== undefined
            ? `Available balance: ${(Number(availableUsdt) || 0).toLocaleString()} USDT`
            : 'Balance is verified against your ledger wallet on submit'
        }
        required
      />

      <div className="bg-slate-50 border border-slate-100 rounded-xl p-4 space-y-2 text-sm">
        <div className="flex justify-between">
          <span className="text-slate-500">Network Fee ({network})</span>
          <span className="font-medium text-brand-primary">{fee.toFixed(2)} USDT</span>
        </div>
        <div className="flex justify-between pt-2 border-t border-slate-200 font-bold">
          <span className="text-brand-primary">Recipient Receives</span>
          <span className="text-emerald-600">{netReceived.toFixed(2)} USDT</span>
        </div>
      </div>

      <Button type="submit" fullWidth loading={loading}>
        Withdraw USDT
      </Button>
    </form>
  )
}

export default UsdtWithdrawForm
