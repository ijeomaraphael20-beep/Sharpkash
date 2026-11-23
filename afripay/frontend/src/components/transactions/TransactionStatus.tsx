import React from 'react'
import Badge from '../ui/Badge'
import type { Transaction } from '../../types'

interface TransactionStatusProps {
  status: Transaction['status'] | string
}

const TransactionStatus: React.FC<TransactionStatusProps> = ({ status }) => {
  const normalized = status.toLowerCase()

  const map: Record<string, { variant: 'success' | 'pending' | 'info' | 'danger' | 'warning' | 'neutral'; label: string }> = {
    completed: { variant: 'success', label: 'Completed' },
    successful: { variant: 'success', label: 'Successful' },
    confirmed: { variant: 'success', label: 'Confirmed' },
    approved: { variant: 'success', label: 'Approved' },
    pending: { variant: 'pending', label: 'Pending' },
    processing: { variant: 'info', label: 'Processing' },
    failed: { variant: 'danger', label: 'Failed' },
    rejected: { variant: 'danger', label: 'Rejected' },
    cancelled: { variant: 'neutral', label: 'Cancelled' },
    reversed: { variant: 'warning', label: 'Reversed' },
  }

  const cfg = map[normalized] ?? { variant: 'neutral' as const, label: status }

  return (
    <Badge variant={cfg.variant} dot>
      {cfg.label}
    </Badge>
  )
}

export default TransactionStatus
