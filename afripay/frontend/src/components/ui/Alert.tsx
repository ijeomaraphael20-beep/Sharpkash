import React from 'react'
import { clsx } from 'clsx'
import { AlertCircle, CheckCircle, Info, AlertTriangle, X } from 'lucide-react'

type AlertVariant = 'success' | 'error' | 'warning' | 'info'

interface AlertProps {
  variant: AlertVariant
  title?: string
  message: string
  onClose?: () => void
  className?: string
}

const configs: Record<AlertVariant, { bg: string; border: string; text: string; icon: React.ReactNode }> = {
  success: {
    bg: 'bg-emerald-50',
    border: 'border-emerald-200',
    text: 'text-emerald-800',
    icon: <CheckCircle size={18} className="text-emerald-500" />,
  },
  error: {
    bg: 'bg-red-50',
    border: 'border-red-200',
    text: 'text-red-800',
    icon: <AlertCircle size={18} className="text-red-500" />,
  },
  warning: {
    bg: 'bg-amber-50',
    border: 'border-amber-200',
    text: 'text-amber-800',
    icon: <AlertTriangle size={18} className="text-amber-500" />,
  },
  info: {
    bg: 'bg-blue-50',
    border: 'border-blue-200',
    text: 'text-blue-800',
    icon: <Info size={18} className="text-blue-500" />,
  },
}

const Alert: React.FC<AlertProps> = ({ variant, title, message, onClose, className }) => {
  const { bg, border, text, icon } = configs[variant]

  return (
    <div className={clsx('flex items-start gap-3 p-4 rounded-xl border', bg, border, className)}>
      <div className="mt-0.5 flex-shrink-0">{icon}</div>
      <div className="flex-1 min-w-0">
        {title && <p className={clsx('font-semibold text-sm', text)}>{title}</p>}
        <p className={clsx('text-sm', text, title && 'mt-0.5')}>{message}</p>
      </div>
      {onClose && (
        <button
          onClick={onClose}
          className={clsx('flex-shrink-0 p-0.5 rounded hover:opacity-70 transition-opacity', text)}
        >
          <X size={16} />
        </button>
      )}
    </div>
  )
}

export default Alert
