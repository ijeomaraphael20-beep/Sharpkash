import React from 'react'
import { TrendingUp, TrendingDown } from 'lucide-react'
import { formatCurrency } from '../../utils/format'
import type { CryptoAsset } from '../../types'

interface CryptoPriceCardProps {
  asset: CryptoAsset
  selected?: boolean
  onClick?: () => void
}

const symbolColors: Record<string, string> = {
  BTC: 'bg-amber-500 text-white',
  ETH: 'bg-indigo-600 text-white',
  USDT: 'bg-emerald-600 text-white',
}

const CryptoPriceCard: React.FC<CryptoPriceCardProps> = ({ asset, selected, onClick }) => {
  const isPositive = asset.price_change_percentage_24h >= 0

  return (
    <div
      onClick={onClick}
      className={`bg-white rounded-xl shadow-lg p-5 border transition-all duration-200 hover:shadow-xl cursor-pointer ${
        selected ? 'border-brand-accent ring-2 ring-brand-accent/20' : 'border-slate-100'
      }`}
    >
      <div className="flex items-center justify-between">
        <div className="flex items-center gap-3">
          <div
            className={`w-10 h-10 rounded-xl flex items-center justify-center font-extrabold text-sm ${
              symbolColors[asset.symbol] ?? 'bg-brand-primary text-white'
            }`}
          >
            {asset.symbol}
          </div>
          <div>
            <h3 className="text-sm font-bold text-brand-primary">{asset.name}</h3>
            <p className="text-xs text-slate-400">{asset.symbol}/USD</p>
          </div>
        </div>
        <span
          className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold ${
            isPositive ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700'
          }`}
        >
          {isPositive ? <TrendingUp size={13} /> : <TrendingDown size={13} />}
          {isPositive ? '+' : ''}
          {asset.price_change_percentage_24h.toFixed(2)}%
        </span>
      </div>

      <div className="mt-4 flex items-baseline justify-between">
        <p className="text-2xl font-extrabold text-brand-primary">
          {formatCurrency(asset.current_price, 'USD')}
        </p>
        <p className="text-xs text-slate-500">
          ≈ {formatCurrency(asset.current_price * 1580, 'NGN')}
        </p>
      </div>
    </div>
  )
}

export default CryptoPriceCard
