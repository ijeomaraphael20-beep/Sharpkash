import React from 'react'
import { Wifi, Clock } from 'lucide-react'
import { clsx } from 'clsx'
import { formatCurrency } from '../../utils/format'
import type { DataPackage } from '../../types'

interface DataBundleCardProps {
  bundle: DataPackage
  selected?: boolean
  onSelect: (bundle: DataPackage) => void
}

const DataBundleCard: React.FC<DataBundleCardProps> = ({ bundle, selected = false, onSelect }) => {
  return (
    <button
      type="button"
      onClick={() => onSelect(bundle)}
      className={clsx(
        'text-left p-4 rounded-xl border-2 transition-all duration-200 flex flex-col justify-between bg-white hover:shadow-md',
        selected
          ? 'border-brand-accent bg-emerald-50/40 ring-2 ring-brand-accent/20 shadow-md'
          : 'border-slate-100 hover:border-slate-300'
      )}
    >
      <div className="flex items-center justify-between gap-2">
        <span className="w-8 h-8 rounded-lg bg-brand-primary/5 text-brand-primary flex items-center justify-center">
          <Wifi size={16} />
        </span>
        <span className="text-[11px] font-semibold uppercase px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">
          {bundle.network}
        </span>
      </div>

      <div className="mt-3">
        <p className="text-xl font-extrabold text-brand-primary">{bundle.size}</p>
        <p className="text-xs text-slate-500 flex items-center gap-1 mt-0.5">
          <Clock size={12} /> Valid for {bundle.validity}
        </p>
      </div>

      <div className="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between">
        <span className="text-sm font-bold text-emerald-600">
          {formatCurrency(bundle.price, 'NGN')}
        </span>
        <span className="text-[11px] font-semibold text-brand-secondary">Select &rarr;</span>
      </div>
    </button>
  )
}

export default DataBundleCard
