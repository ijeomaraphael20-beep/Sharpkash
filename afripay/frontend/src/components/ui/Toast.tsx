import React, { useEffect, useState } from 'react'
import { CheckCircle, AlertCircle, Info, AlertTriangle, X } from 'lucide-react'
import { clsx } from 'clsx'
import { useToast, type Toast } from '../../hooks/useToast'

const iconMap = {
  success: <CheckCircle size={20} className="text-emerald-500" />,
  error: <AlertCircle size={20} className="text-red-500" />,
  info: <Info size={20} className="text-blue-500" />,
  warning: <AlertTriangle size={20} className="text-amber-500" />,
}

const bgMap = {
  success: 'border-l-4 border-emerald-500',
  error: 'border-l-4 border-red-500',
  info: 'border-l-4 border-blue-500',
  warning: 'border-l-4 border-amber-500',
}

const ToastItem: React.FC<{ toast: Toast; onDismiss: (id: string) => void }> = ({ toast, onDismiss }) => (
  <div
    className={clsx(
      'flex items-start gap-3 bg-white rounded-xl shadow-xl p-4 min-w-[320px] max-w-sm',
      'animate-slide-up',
      bgMap[toast.type]
    )}
  >
    <div className="flex-shrink-0 mt-0.5">{iconMap[toast.type]}</div>
    <div className="flex-1 min-w-0">
      <p className="text-sm font-semibold text-brand-text">{toast.title}</p>
      {toast.message && <p className="text-sm text-gray-500 mt-0.5">{toast.message}</p>}
    </div>
    <button
      onClick={() => onDismiss(toast.id)}
      className="flex-shrink-0 p-0.5 rounded hover:bg-gray-100 text-gray-400 hover:text-gray-600 transition-colors"
    >
      <X size={16} />
    </button>
  </div>
)

export const ToastContainer: React.FC = () => {
  const { subscribe, dismiss } = useToast()
  const [toasts, setToasts] = useState<Toast[]>([])

  useEffect(() => {
    const unsubscribe = subscribe(setToasts)
    return unsubscribe
  }, [subscribe])

  if (toasts.length === 0) return null

  return (
    <div className="fixed bottom-4 right-4 z-[100] flex flex-col gap-2">
      {toasts.map((t) => (
        <ToastItem key={t.id} toast={t} onDismiss={dismiss} />
      ))}
    </div>
  )
}

export default ToastContainer
