import React from 'react'
import { useNavigate } from 'react-router-dom'
import {
  PlusCircle,
  ArrowUpRight,
  Send,
  Bitcoin,
  TrendingDown,
  Download,
  Upload,
  Smartphone,
  Wifi,
  Plane,
  Receipt,
  Grid,
} from 'lucide-react'
import { toast } from '../../hooks/useToast'

interface QuickActionItem {
  label: string
  icon: React.ReactNode
  color: string
  to?: string
  state?: Record<string, unknown>
}

const actions: QuickActionItem[] = [
  { label: 'Add Money', icon: <PlusCircle size={20} />, color: 'bg-emerald-50 text-emerald-600', to: '/dashboard/wallets', state: { action: 'fund' } },
  { label: 'Withdraw', icon: <ArrowUpRight size={20} />, color: 'bg-blue-50 text-blue-600', to: '/dashboard/wallets', state: { action: 'withdraw' } },
  { label: 'Transfer', icon: <Send size={20} />, color: 'bg-indigo-50 text-indigo-600', to: '/dashboard/wallets', state: { action: 'transfer' } },
  { label: 'Buy Crypto', icon: <Bitcoin size={20} />, color: 'bg-amber-50 text-amber-600', to: '/dashboard/crypto', state: { tab: 'buy' } },
  { label: 'Sell Crypto', icon: <TrendingDown size={20} />, color: 'bg-rose-50 text-rose-600', to: '/dashboard/crypto', state: { tab: 'sell' } },
  { label: 'Deposit USDT', icon: <Download size={20} />, color: 'bg-teal-50 text-teal-600', to: '/dashboard/crypto', state: { tab: 'deposit' } },
  { label: 'Withdraw USDT', icon: <Upload size={20} />, color: 'bg-cyan-50 text-cyan-600', to: '/dashboard/crypto', state: { tab: 'withdraw' } },
  { label: 'Buy Airtime', icon: <Smartphone size={20} />, color: 'bg-yellow-50 text-yellow-600', to: '/dashboard/airtime' },
  { label: 'Buy Data', icon: <Wifi size={20} />, color: 'bg-purple-50 text-purple-600', to: '/dashboard/data' },
  { label: 'Book Flight', icon: <Plane size={20} />, color: 'bg-sky-50 text-sky-600', to: '/dashboard/flights' },
  { label: 'Pay Bills', icon: <Receipt size={20} />, color: 'bg-orange-50 text-orange-600', to: '/dashboard/bills' },
  { label: 'More', icon: <Grid size={20} />, color: 'bg-slate-100 text-slate-600' },
]

const QuickActions: React.FC = () => {
  const navigate = useNavigate()

  const handleClick = (item: QuickActionItem) => {
    if (item.to) {
      navigate(item.to, { state: item.state })
    } else {
      toast.info('More Services', 'Virtual USD cards, savings vaults & gift cards coming soon!')
    }
  }

  return (
    <div className="bg-white rounded-xl shadow-lg p-6">
      <div className="flex items-center justify-between mb-4">
        <h2 className="text-base font-bold text-brand-primary">Quick Actions</h2>
        <span className="text-xs text-slate-400">12 instant services</span>
      </div>
      <div className="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-3">
        {actions.map((item) => (
          <button
            key={item.label}
            type="button"
            onClick={() => handleClick(item)}
            className="flex flex-col items-center gap-2 p-3 rounded-xl border border-slate-100 hover:border-brand-accent/40 hover:bg-slate-50 transition-all duration-200 group"
          >
            <div
              className={`w-11 h-11 rounded-xl flex items-center justify-center transition-transform duration-200 group-hover:scale-110 ${item.color}`}
            >
              {item.icon}
            </div>
            <span className="text-xs font-medium text-brand-text text-center leading-tight">
              {item.label}
            </span>
          </button>
        ))}
      </div>
    </div>
  )
}

export default QuickActions
