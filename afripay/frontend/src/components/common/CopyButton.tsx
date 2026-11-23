import React, { useState } from 'react'
import { Copy, Check } from 'lucide-react'
import { clsx } from 'clsx'
import { toast } from '../../hooks/useToast'

interface CopyButtonProps {
  text: string
  label?: string
  successMessage?: string
  className?: string
  size?: 'sm' | 'md'
}

const CopyButton: React.FC<CopyButtonProps> = ({
  text,
  label,
  successMessage = 'Copied to clipboard',
  className,
  size = 'sm',
}) => {
  const [copied, setCopied] = useState(false)

  const handleCopy = async () => {
    try {
      await navigator.clipboard.writeText(text)
      setCopied(true)
      toast.success('Copied!', successMessage)
      setTimeout(() => setCopied(false), 2000)
    } catch {
      toast.error('Copy Failed', 'Please copy the text manually.')
    }
  }

  return (
    <button
      type="button"
      onClick={handleCopy}
      className={clsx(
        'inline-flex items-center gap-1.5 font-medium rounded-lg border transition-all duration-200',
        copied
          ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
          : 'bg-white border-gray-200 text-slate-600 hover:bg-gray-50 hover:text-brand-primary',
        size === 'sm' ? 'px-2.5 py-1.5 text-xs' : 'px-3.5 py-2 text-sm',
        className
      )}
    >
      {copied ? <Check size={14} /> : <Copy size={14} />}
      {label ? (copied ? 'Copied' : label) : copied ? 'Copied' : 'Copy'}
    </button>
  )
}

export default CopyButton
