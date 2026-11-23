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

interface SellFormProps {
  assets: CryptoAsset[]
  ngnPerUsd?: number
  onSuccess?: (order: CryptoOrder) => void
}

const FEE_RATE = 0.005

const SellForm: React.FC<SellFormProps> = ({ assets, ngnPerUsd = 1565, onSuccess }) => {
  const queryClient = useQueryClient()
  const [symbol, setSymbol] = useState(assets[0]?.symbol ?? 'BTC')
  const [cryptoAmount, setCryptoAmount] = useState('0.01')
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState<string | null>(null)

  const selectedAsset = assets.find((a) => a.symbol === symbol) ?? assets[0]
  const parsedQty = Math.max(0, Number(cryptoAmount) || 0)
  const ngnRate = (selectedAsset?.current_price ?? 0) * ngnPerUsd
  const grossNgn = parsedQty * ngnRate
  const feeNgn = grossNgn * FEE_RATE
  const netNgn = Math.max(0, grossNgn - feeNgn)

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    if (!selectedAsset || ngnRate <= 0) {
      setError('Live crypto rates are currently unavailable.')
      return
    }
    if (parsedQty <= 0) {
      const msg = 'Please enter an amount greater than 0.'
      setError(msg)
      toast.warning('Invalid Amount', msg)
      return
    }
    setLoading(true)
    try {
      const res = await cryptoApi.sell({ asset: symbol, amount: parsedQty, currency: 'NGN' })
      const order = res.data.data
      queryClient.invalidateQueries({ queryKey: ['wallets'] })
      queryClient.invalidateQueries({ queryKey: ['transactions'] })
      queryClient.invalidateQueries({ queryKey: ['crypto'] })
      toast.success(
        'Crypto Sale Submitted',
        res.data.message || `Sold ${order.amount} ${order.asset} (${order.status}).`
      )
      onSuccess?.(order)
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Unable to execute crypto sell order.')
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
        label="Asset to Sell"
        value={symbol}
        onChange={(e) => setSymbol(e.target.value)}
        options={assets.map((a) => ({
          value: a.symbol,
          label: `${a.name} (${a.symbol})`,
        }))}
      />

      <Input
        label={`Quantity (${symbol})`}
        type="number"
        step="any"
        min={0}
        value={cryptoAmount}
        onChange={(e) => setCryptoAmount(e.target.value)}
        placeholder="e.g. 0.01"
      />

      <div className="bg-slate-50 border border-slate-100 rounded-xl p-4 space-y-2 text-sm">
        <div className="flex justify-between">
          <span className="text-slate-500">Sell Rate (1 {symbol})</span>
          <span className="font-semibold text-brand-primary">{formatCurrency(ngnRate, 'NGN')}</span>
        </div>
        <div className="flex justify-between">
          <span className="text-slate-500">Gross Value</span>
          <span className="font-medium text-brand-primary">{formatCurrency(grossNgn, 'NGN')}</span>
        </div>
        <div className="flex justify-between">
          <span className="text-slate-500">Service Fee (0.5%)</span>
          <span className="text-red-600">-{formatCurrency(feeNgn, 'NGN')}</span>
        </div>
        <div className="flex justify-between pt-2 border-t border-slate-200 font-bold">
          <span className="text-brand-primary">Estimated NGN Proceeds</span>
          <span className="text-emerald-600">{formatCurrency(netNgn, 'NGN')}</span>
        </div>
      </div>

      <Button type="submit" variant="secondary" fullWidth loading={loading} disabled={assets.length === 0}>
        Confirm &amp; Sell {symbol}
      </Button>
    </form>
  )
}

export default SellForm
