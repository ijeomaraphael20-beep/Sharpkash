import React, { useState } from 'react'
import { clsx } from 'clsx'

interface Tab {
  id: string
  label: string
  icon?: React.ReactNode
  count?: number
}

interface TabsProps {
  tabs: Tab[]
  activeTab?: string
  onChange?: (id: string) => void
  variant?: 'line' | 'pill'
  className?: string
}

const Tabs: React.FC<TabsProps> = ({
  tabs,
  activeTab: controlledTab,
  onChange,
  variant = 'line',
  className,
}) => {
  const [internalTab, setInternalTab] = useState(tabs[0]?.id)
  const activeTab = controlledTab ?? internalTab

  const handleChange = (id: string) => {
    setInternalTab(id)
    onChange?.(id)
  }

  return (
    <div
      className={clsx(
        variant === 'line' ? 'border-b border-gray-200' : 'bg-gray-100 rounded-xl p-1',
        'flex gap-1',
        className
      )}
    >
      {tabs.map((tab) => (
        <button
          key={tab.id}
          onClick={() => handleChange(tab.id)}
          className={clsx(
            'flex items-center gap-2 font-medium text-sm transition-all duration-200',
            variant === 'line'
              ? clsx(
                  'px-4 py-3 border-b-2 -mb-px',
                  activeTab === tab.id
                    ? 'border-brand-accent text-brand-accent'
                    : 'border-transparent text-gray-500 hover:text-brand-text hover:border-gray-300'
                )
              : clsx(
                  'px-4 py-2 rounded-lg',
                  activeTab === tab.id
                    ? 'bg-white shadow text-brand-primary'
                    : 'text-gray-500 hover:text-brand-text'
                )
          )}
        >
          {tab.icon}
          {tab.label}
          {tab.count !== undefined && (
            <span className={clsx(
              'rounded-full text-xs px-1.5 py-0.5 font-semibold',
              activeTab === tab.id ? 'bg-brand-accent text-white' : 'bg-gray-200 text-gray-600'
            )}>
              {tab.count}
            </span>
          )}
        </button>
      ))}
    </div>
  )
}

export default Tabs
