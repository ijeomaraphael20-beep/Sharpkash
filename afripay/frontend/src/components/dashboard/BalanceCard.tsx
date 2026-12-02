import React, { useState } from 'react'
import { Eye, EyeOff, TrendingUp, TrendingDown } from 'lucide-react'
import { clsx } from 'clsx'
import { formatCurrency } from '../../utils/format'

interface BalanceCardProps {
  title: string
  balance: number
  currency: string
  subtitle?: string
  changePercent?: number
  variant?: 'navy' | 'emerald' | 'slate'
  icon?: React.ReactNode
  action?: React.ReactNode
}

const variantStyles = {
  navy: 'bg-gradient-to-br from-brand-primary via-brand-secondary to-brand-primary text-[#F7F5EF]',
  emerald: 'bg-gradient-to-br from-brand-accent-dark via-brand-accent to-[#7FA58E] text-[#F7F5EF]',
  slate: 'bg-[#FFFDF9] text-brand-primary border border-[#E5E2D8]',
}

const BalanceCard: React.FC<BalanceCardProps> = ({
  title,
  balance,
  currency,
  subtitle,
  changePercent,
  variant = 'navy',
  icon,
  action,
}) => {
  const [hidden, setHidden] = useState(false)
  const isLight = variant === 'slate'

  return (
    <div
      className={clsx(
        'rounded-xl shadow-lg p-6 transition-all duration-200 hover:shadow-xl relative overflow-hidden',
        variantStyles[variant]
      )}
    >
      <div className="flex items-start justify-between gap-2">
        <div className="flex items-center gap-2.5">
          {icon && (
            <div
              className={clsx(
                'w-10 h-10 rounded-xl flex items-center justify-center',
                isLight ? 'bg-emerald-50 text-brand-accent-dark' : 'bg-white/15 text-[#F7F5EF]'
              )}
            >
              {icon}
            </div>
          )}
          <div>
            <p className={clsx('text-xs font-medium uppercase tracking-wider', isLight ? 'text-slate-500' : 'text-slate-300')}>
              {title}
            </p>
            {subtitle && (
              <p className={clsx('text-[11px] mt-0.5', isLight ? 'text-slate-400' : 'text-slate-400')}>
                {subtitle}
              </p>
            )}
          </div>
        </div>

        <button
          type="button"
          onClick={() => setHidden((h) => !h)}
          className={clsx(
            'p-1.5 rounded-lg transition-colors',
            isLight ? 'text-slate-400 hover:bg-slate-100' : 'text-slate-300 hover:bg-white/10'
          )}
          aria-label={hidden ? 'Show balance' : 'Hide balance'}
        >
          {hidden ? <EyeOff size={16} /> : <Eye size={16} />}
        </button>
      </div>

      <div className="mt-5">
        <p className="text-2xl sm:text-3xl font-extrabold tracking-tight">
          {hidden ? '••••••••' : formatCurrency(balance, currency)}
        </p>

        <div className="mt-3 flex items-center justify-between gap-2">
          {changePercent !== undefined ? (
            <span
              className={clsx(
                'inline-flex items-center gap-1 text-xs font-semibold px-2 py-0.5 rounded-full',
                changePercent >= 0
                  ? isLight
                    ? 'bg-emerald-50 text-emerald-700'
                    : 'bg-emerald-400/20 text-emerald-200'
                  : isLight
                  ? 'bg-red-50 text-red-700'
                  : 'bg-red-400/20 text-red-200'
              )}
            >
              {changePercent >= 0 ? <TrendingUp size={12} /> : <TrendingDown size={12} />}
              {changePercent >= 0 ? '+' : ''}
              {changePercent.toFixed(1)}% (30d)
            </span>
          ) : (
            <span className={clsx('text-xs', isLight ? 'text-slate-400' : 'text-slate-300')}>
              Available Balance
            </span>
          )}
          {action}
        </div>
      </div>
    </div>
  )
}

export default BalanceCard
