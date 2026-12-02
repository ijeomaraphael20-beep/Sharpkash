import React from 'react'
import { Download, ShieldCheck } from 'lucide-react'
import Modal from '../ui/Modal'
import Button from '../ui/Button'
import CopyButton from '../common/CopyButton'
import TransactionStatus from './TransactionStatus'
import { formatCurrency, formatDate } from '../../utils/format'
import { toast } from '../../hooks/useToast'
import type { Transaction } from '../../types'

interface TransactionDetailProps {
  transaction: Transaction | null
  onClose: () => void
}

const TransactionDetail: React.FC<TransactionDetailProps> = ({ transaction, onClose }) => {
  if (!transaction) return null

  const handleDownloadReceipt = () => {
    const receiptText = [
      'SHARPKASH TRANSACTION RECEIPT',
      '===========================',
      `Reference:   ${transaction.reference}`,
      `Date:        ${formatDate(transaction.created_at)}`,
      `Type:        ${transaction.type.toUpperCase()}`,
      `Description: ${transaction.description}`,
      `Amount:      ${formatCurrency(transaction.amount, transaction.currency)}`,
      `Fee:         ${formatCurrency(transaction.fee, transaction.currency)}`,
      `Status:      ${transaction.status.toUpperCase()}`,
      '===========================',
      'SharpKash Financial Technologies Ltd.',
    ].join('\n')

    const blob = new Blob([receiptText], { type: 'text/plain;charset=utf-8' })
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `SharpKash-Receipt-${transaction.reference}.txt`
    a.click()
    URL.revokeObjectURL(url)
    toast.success('Receipt Downloaded', `Saved receipt for ${transaction.reference}`)
  }

  return (
    <Modal isOpen={!!transaction} onClose={onClose} title="Transaction Receipt" size="md">
      <div className="space-y-5">
        {/* Header receipt card */}
        <div className="bg-brand-primary text-white rounded-xl p-5 text-center">
          <div className="inline-flex items-center gap-1.5 text-emerald-400 text-xs font-semibold mb-2">
            <ShieldCheck size={16} />
            SharpKash Verified Receipt
          </div>
          <p className="text-3xl font-extrabold">
            {formatCurrency(transaction.amount, transaction.currency)}
          </p>
          <div className="mt-2 flex justify-center">
            <TransactionStatus status={transaction.status} />
          </div>
        </div>

        {/* Key-value details */}
        <div className="divide-y divide-slate-100 border border-slate-100 rounded-xl px-4">
          <div className="py-3 flex items-center justify-between gap-2 text-sm">
            <span className="text-slate-500">Reference</span>
            <div className="flex items-center gap-2">
              <span className="font-mono text-xs font-semibold text-brand-primary">
                {transaction.reference}
              </span>
              <CopyButton text={transaction.reference} />
            </div>
          </div>
          <div className="py-3 flex items-center justify-between text-sm">
            <span className="text-slate-500">Type</span>
            <span className="font-semibold capitalize text-brand-primary">
              {transaction.type.replace('_', ' ')}
            </span>
          </div>
          <div className="py-3 flex items-center justify-between text-sm">
            <span className="text-slate-500">Description</span>
            <span className="font-medium text-brand-primary text-right max-w-[60%]">
              {transaction.description}
            </span>
          </div>
          <div className="py-3 flex items-center justify-between text-sm">
            <span className="text-slate-500">Transaction Fee</span>
            <span className="font-medium text-brand-primary">
              {formatCurrency(transaction.fee, transaction.currency)}
            </span>
          </div>
          <div className="py-3 flex items-center justify-between text-sm">
            <span className="text-slate-500">Currency</span>
            <span className="font-semibold text-brand-primary">{transaction.currency}</span>
          </div>
          <div className="py-3 flex items-center justify-between text-sm">
            <span className="text-slate-500">Date &amp; Time</span>
            <span className="font-medium text-brand-primary">
              {formatDate(transaction.created_at)}
            </span>
          </div>
        </div>

        <div className="flex gap-3 pt-2">
          <Button variant="ghost" fullWidth onClick={onClose}>
            Close
          </Button>
          <Button
            fullWidth
            leftIcon={<Download size={16} />}
            onClick={handleDownloadReceipt}
          >
            Download Receipt
          </Button>
        </div>
      </div>
    </Modal>
  )
}

export default TransactionDetail
