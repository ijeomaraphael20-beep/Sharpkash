import React from 'react'
import { clsx } from 'clsx'
import type { TelecomNetwork } from '../../utils/format'

export const TELECOM_NETWORKS: {
  id: TelecomNetwork
  name: string
  tagline: string
  bg: string
  border: string
  badge: string
}[] = [
  {
    id: 'mtn',
    name: 'MTN',
    tagline: 'Everywhere You Go',
    bg: 'bg-yellow-400 text-slate-900',
    border: 'border-yellow-400',
    badge: 'bg-yellow-500 text-slate-900',
  },
  {
    id: 'airtel',
    name: 'Airtel',
    tagline: 'Smartphone Network',
    bg: 'bg-red-600 text-white',
    border: 'border-red-600',
    badge: 'bg-red-700 text-white',
  },
  {
    id: 'glo',
    name: 'Glo',
    tagline: 'Rule Your World',
    bg: 'bg-green-600 text-white',
    border: 'border-green-600',
    badge: 'bg-green-700 text-white',
  },
  {
    id: '9mobile',
    name: '9mobile',
    tagline: 'Here For You',
    bg: 'bg-teal-600 text-white',
    border: 'border-teal-600',
    badge: 'bg-teal-700 text-white',
  },
]

interface NetworkSelectorProps {
  selected: TelecomNetwork
  onSelect: (network: TelecomNetwork) => void
  autoDetected?: boolean
}

const NetworkSelector: React.FC<NetworkSelectorProps> = ({
  selected,
  onSelect,
  autoDetected = false,
}) => {
  return (
    <div>
      <div className="flex items-center justify-between mb-2">
        <label className="text-sm font-medium text-brand-text">Select Mobile Network</label>
        {autoDetected && (
          <span className="text-xs font-semibold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full">
            Auto-detected
          </span>
        )}
      </div>
      <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
        {TELECOM_NETWORKS.map((net) => {
          const isSelected = selected === net.id
          return (
            <button
              key={net.id}
              type="button"
              onClick={() => onSelect(net.id)}
              className={clsx(
                'p-4 rounded-xl border-2 text-left transition-all duration-200 flex flex-col justify-between',
                isSelected
                  ? `${net.border} ring-2 ring-offset-2 ring-brand-accent shadow-lg scale-[1.02]`
                  : 'border-slate-200 hover:border-slate-300 bg-white'
              )}
            >
              <div className={`w-10 h-10 rounded-xl flex items-center justify-center font-black text-xs mb-3 ${net.bg}`}>
                {net.name.toUpperCase()}
              </div>
              <div>
                <p className="font-bold text-sm text-brand-primary">{net.name}</p>
                <p className="text-[11px] text-slate-500">{net.tagline}</p>
              </div>
            </button>
          )
        })}
      </div>
    </div>
  )
}

export default NetworkSelector
