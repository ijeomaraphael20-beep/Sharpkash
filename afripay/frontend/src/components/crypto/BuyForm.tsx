import React, { useState } from 'react'
import { useQueryClient } from '@tanstack/react-query'
import Button from '../ui/Button'
import Input from '../ui/Input'
import Select from '../ui/Select'
import Alert from '../ui/Alert'
import cryptoApi from '../../api/crypto'
import { formatCurrency } from '../../utils/format'
import { getApiErrorMessage } from '../../utils/errors'
import { toast } from '../../hooks/useToast'
import type { CryptoAsset, CryptoOrder } from '../../types'

interface BuyFormProps {
  assets: CryptoAsset[]
  ngnPerUsd?: number
  onSuccess?: (order: CryptoOrder) => void
}

const FEE_RATE = 0.005

const BuyForm: React.FC<BuyFormProps> = ({ assets, ngnPerUsd = 1580, onSuccess }) => {
  const queryClient = useQueryClient()
  const [symbol, setSymbol] = useState(assets[0]?.symbol ?? 'BTC')
  const [ngnAmount, setNgnAmount] = useState('100000')
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState<string | null>(null)

  const selectedAsset = assets.find((a) => a.symbol === symbol) ?? assets[0]
  const parsedAmount = Math.max(0, Number(ngnAmount) || 0)
  const feeNgn = parsedAmount * FEE_RATE
  const totalNgn = parsedAmount + feeNgn
  const ngnRate = (selectedAsset?.current_price ?? 0) * ngnPerUsd
  const estimatedCrypto = ngnRate > 0 ? parsedAmount / ngnRate : 0

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    if (!selectedAsset || ngnRate <= 0) {
      setError('Live crypto rates are currently unavailable. Please refresh and try again.')
      return
    }
    if (parsedAmount < 5000) {
      const msg = 'Minimum crypto purchase is ₦5,000.'
      setError(msg)
      toast.warning('Minimum Order', msg)
      return
    }
    setLoading(true)
    try {
      const res = await cryptoApi.buy({ asset: symbol, amount: estimatedCrypto, currency: 'NGN' })
      const order = res.data.data
      queryClient.invalidateQueries({ queryKey: ['wallets'] })
      queryClient.invalidateQueries({ queryKey: ['transactions'] })
      queryClient.invalidateQueries({ queryKey: ['crypto'] })
      toast.success(
        'Crypto Order Submitted',
        res.data.message || `Bought ${order.amount} ${order.asset} (${order.status}).`
      )
      onSuccess?.(order)
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Unable to execute crypto purchase order.')
      setError(msg)
      toast.error('Order Failed', msg)
    } finally {
      setLoading(false)
    }
  }

  return (
    <form onSubmit={handleSubmit} className="space-y-4">
      {error && <Alert variant="error" message={error} onClose={() => setError(null)} />}

      <Select
        label="Select Crypto Asset"
        value={symbol}
        onChange={(e) => setSymbol(e.target.value)}
        options={assets.map((a) => ({
          value: a.symbol,
          label: `${a.name} (${a.symbol}) — ${formatCurrency(a.current_price, 'USD')}`,
        }))}
      />

      <Input
        label="Amount to Spend (NGN)"
        type="number"
        min={5000}
        step={500}
        value={ngnAmount}
        onChange={(e) => setNgnAmount(e.target.value)}
        placeholder="e.g. 100000"
        helperText="Minimum order: ₦5,000"
      />

      <div className="bg-slate-50 border border-slate-100 rounded-xl p-4 space-y-2 text-sm">
        <div className="flex justify-between">
          <span className="text-slate-500">Live Rate (1 {symbol})</span>
          <span className="font-semibold text-brand-primary">{formatCurrency(ngnRate, 'NGN')}</span>
        </div>
        <div className="flex justify-between">
          <span className="text-slate-500">Estimated Quantity</span>
          <span className="font-bold text-emerald-600">
            {estimatedCrypto.toFixed(6)} {symbol}
          </span>
        </div>
        <div className="flex justify-between">
          <span className="text-slate-500">Platform Fee (0.5%)</span>
          <span className="font-medium text-brand-primary">{formatCurrency(feeNgn, 'NGN')}</span>
        </div>
        <div className="flex justify-between pt-2 border-t border-slate-200 font-bold">
          <span className="text-brand-primary">Total Payable</span>
          <span className="text-brand-primary">{formatCurrency(totalNgn, 'NGN')}</span>
        </div>
      </div>

      <Button type="submit" fullWidth loading={loading} disabled={assets.length === 0}>
        Buy {symbol} Instantly
      </Button>
    </form>
  )
}

export default BuyForm
