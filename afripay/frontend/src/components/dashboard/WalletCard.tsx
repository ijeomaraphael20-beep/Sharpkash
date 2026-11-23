import React from 'react'
import { Plus, ArrowUpRight, Send } from 'lucide-react'
import Badge from '../ui/Badge'
import CopyButton from '../common/CopyButton'
import { formatCurrency } from '../../utils/format'
import type { Wallet } from '../../types'

interface WalletCardProps {
  wallet: Wallet
  selected?: boolean
  onSelect?: () => void
  onFund?: () => void
  onWithdraw?: () => void
  onTransfer?: () => void
}

const currencyMeta: Record<string, { name: string; flag: string; accent: string }> = {
  NGN: { name: 'Nigerian Naira', flag: '🇳🇬', accent: 'from-brand-primary to-brand-secondary' },
  USD: { name: 'US Dollar', flag: '🇺🇸', accent: 'from-slate-800 to-slate-900' },
  USDT: { name: 'Tether USD', flag: '₮', accent: 'from-emerald-700 to-teal-900' },
  BTC: { name: 'Bitcoin', flag: '₿', accent: 'from-amber-600 to-amber-800' },
  ETH: { name: 'Ethereum', flag: 'Ξ', accent: 'from-indigo-700 to-slate-900' },
}

const WalletCard: React.FC<WalletCardProps> = ({
  wallet,
  selected = false,
  onSelect,
  onFund,
  onWithdraw,
  onTransfer,
}) => {
  const meta = currencyMeta[wallet.currency] ?? {
    name: wallet.currency,
    flag: '💳',
    accent: 'from-brand-primary to-brand-secondary',
  }

  return (
    <div
      onClick={onSelect}
      className={`rounded-xl shadow-lg p-5 text-white bg-gradient-to-br ${meta.accent} transition-all duration-200 hover:shadow-xl cursor-pointer ${
        selected ? 'ring-2 ring-brand-accent ring-offset-2' : ''
      }`}
    >
      <div className="flex items-center justify-between">
        <div className="flex items-center gap-2.5">
          <span className="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center text-lg font-bold">
            {meta.flag}
          </span>
          <div>
            <p className="text-sm font-bold">{wallet.currency} Wallet</p>
            <p className="text-[11px] text-white/70">{meta.name}</p>
          </div>
        </div>
        <Badge variant={wallet.is_active ? 'success' : 'warning'} size="sm">
          {wallet.is_active ? 'Active' : 'Frozen'}
        </Badge>
      </div>

      <div className="mt-5">
        <p className="text-xs text-white/70">Available Balance</p>
        <p className="text-2xl font-extrabold tracking-tight mt-0.5">
          {formatCurrency(wallet.available_balance, wallet.currency)}
        </p>
        {wallet.locked_balance > 0 && (
          <p className="text-[11px] text-amber-200 mt-1">
            Locked: {formatCurrency(wallet.locked_balance, wallet.currency)}
          </p>
        )}
      </div>

      {wallet.account_number && (
        <div
          className="mt-4 flex items-center justify-between bg-white/10 rounded-lg px-3 py-2 text-xs"
          onClick={(e) => e.stopPropagation()}
        >
          <span className="font-mono text-white/90">{wallet.account_number}</span>
          <CopyButton text={wallet.account_number} className="!bg-white/15 !border-white/20 !text-white hover:!bg-white/25" />
        </div>
      )}

      <div className="mt-4 grid grid-cols-3 gap-2" onClick={(e) => e.stopPropagation()}>
        <button
          type="button"
          onClick={onFund}
          className="flex items-center justify-center gap-1 py-2 rounded-lg bg-brand-accent hover:bg-emerald-500 text-xs font-semibold transition-colors"
        >
          <Plus size={14} /> Fund
        </button>
        <button
          type="button"
          onClick={onWithdraw}
          className="flex items-center justify-center gap-1 py-2 rounded-lg bg-white/15 hover:bg-white/25 text-xs font-semibold transition-colors"
        >
          <ArrowUpRight size={14} /> Send
        </button>
        <button
          type="button"
          onClick={onTransfer}
          className="flex items-center justify-center gap-1 py-2 rounded-lg bg-white/15 hover:bg-white/25 text-xs font-semibold transition-colors"
        >
          <Send size={14} /> Swap
        </button>
      </div>
    </div>
  )
}

export default WalletCard
