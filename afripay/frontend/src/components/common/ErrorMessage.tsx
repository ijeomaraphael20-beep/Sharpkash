import React from 'react'
import { AlertCircle, RefreshCw } from 'lucide-react'
import Button from '../ui/Button'

interface ErrorMessageProps {
  title?: string
  message?: string
  onRetry?: () => void
  className?: string
}

const ErrorMessage: React.FC<ErrorMessageProps> = ({
  title = 'Something went wrong',
  message = 'We could not load this information. Please try again.',
  onRetry,
  className = '',
}) => {
  return (
    <div
      className={`flex flex-col items-center justify-center text-center p-8 bg-red-50/60 border border-red-100 rounded-xl ${className}`}
    >
      <div className="w-12 h-12 rounded-full bg-red-100 text-red-500 flex items-center justify-center mb-3">
        <AlertCircle size={24} />
      </div>
      <h3 className="text-base font-semibold text-red-900">{title}</h3>
      <p className="text-sm text-red-700/80 max-w-md mt-1">{message}</p>
      {onRetry && (
        <div className="mt-4">
          <Button variant="danger" size="sm" leftIcon={<RefreshCw size={14} />} onClick={onRetry}>
            Try Again
          </Button>
        </div>
      )}
    </div>
  )
}

export default ErrorMessage
