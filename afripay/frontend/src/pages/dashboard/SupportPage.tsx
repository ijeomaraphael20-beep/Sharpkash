import React, { useState, useEffect } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Plus, Send, Paperclip, MessageSquare } from 'lucide-react'
import PageHeader from '../../components/common/PageHeader'
import EmptyState from '../../components/common/EmptyState'
import ErrorMessage from '../../components/common/ErrorMessage'
import Button from '../../components/ui/Button'
import Badge from '../../components/ui/Badge'
import Input from '../../components/ui/Input'
import Select from '../../components/ui/Select'
import Modal from '../../components/ui/Modal'
import Alert from '../../components/ui/Alert'
import Spinner from '../../components/ui/Spinner'
import supportApi from '../../api/support'
import { formatDate } from '../../utils/format'
import { getApiErrorMessage } from '../../utils/errors'
import { toast } from '../../hooks/useToast'
import type { SupportTicket } from '../../types'

const SupportPage: React.FC = () => {
  const queryClient = useQueryClient()
  const ticketsQuery = useQuery({
    queryKey: ['support', 'tickets'],
    queryFn: async () => {
      const res = await supportApi.getTickets()
      return res.data.data
    },
  })

  const rawTickets = ticketsQuery.data
  const tickets: SupportTicket[] = Array.isArray(rawTickets)
    ? rawTickets
    : (rawTickets?.data ?? [])
  const [selectedId, setSelectedId] = useState<string | null>(null)
  const [replyText, setReplyText] = useState('')
  const [sendingReply, setSendingReply] = useState(false)
  const [createOpen, setCreateOpen] = useState(false)
  const [formError, setFormError] = useState<string | null>(null)
  const [newTicket, setNewTicket] = useState({ subject: '', category: 'transaction', description: '' })
  const [attachmentFile, setAttachmentFile] = useState<File | null>(null)
  const [submitting, setSubmitting] = useState(false)

  useEffect(() => {
    if (!selectedId && tickets.length > 0) {
      setSelectedId(String(tickets[0].id))
    }
  }, [tickets, selectedId])

  const selectedTicket = tickets.find((t) => String(t.id) === String(selectedId)) ?? tickets[0] ?? null

  const handleCreateTicket = async (e: React.FormEvent) => {
    e.preventDefault()
    setFormError(null)
    setSubmitting(true)
    const formData = new FormData()
    formData.append('subject', newTicket.subject.trim())
    formData.append('category', newTicket.category)
    formData.append('description', newTicket.description.trim())
    if (attachmentFile) formData.append('attachment', attachmentFile)
    try {
      const res = await supportApi.createTicket(formData)
      const created = res.data.data
      queryClient.invalidateQueries({ queryKey: ['support', 'tickets'] })
      setSelectedId(String(created.id))
      setNewTicket({ subject: '', category: 'transaction', description: '' })
      setAttachmentFile(null)
      setCreateOpen(false)
      toast.success('Ticket Created', res.data.message || `Ticket ${created.id} opened.`)
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Unable to create support ticket.')
      setFormError(msg)
      toast.error('Submission Failed', msg)
    } finally {
      setSubmitting(false)
    }
  }

  const handleSendReply = async (e: React.FormEvent) => {
    e.preventDefault()
    if (!selectedTicket || !replyText.trim()) return
    setSendingReply(true)
    try {
      await supportApi.replyTicket(selectedTicket.id, replyText.trim())
      setReplyText('')
      queryClient.invalidateQueries({ queryKey: ['support', 'tickets'] })
      toast.success('Reply Sent', 'Your message has been added to the ticket.')
    } catch (err) {
      toast.error('Reply Failed', getApiErrorMessage(err, 'Unable to send reply.'))
    } finally {
      setSendingReply(false)
    }
  }

  const badgeVariant = (s: SupportTicket['status']) =>
    s === 'resolved' || s === 'closed' ? 'success' : s === 'in_progress' ? 'info' : 'pending'

  return (
    <div className="space-y-6">
      <PageHeader
        title="Help & Support"
        subtitle="Track open disputes and chat directly with SharpKash support engineers"
        actions={
          <Button size="sm" leftIcon={<Plus size={16} />} onClick={() => setCreateOpen(true)}>
            New Support Ticket
          </Button>
        }
      />

      {ticketsQuery.isLoading ? (
        <div className="bg-white rounded-xl shadow-lg p-12 flex justify-center"><Spinner size="lg" /></div>
      ) : ticketsQuery.isError ? (
        <ErrorMessage title="Unable to Load Support Tickets" message="Could not fetch your support conversations." onRetry={() => ticketsQuery.refetch()} />
      ) : tickets.length === 0 ? (
        <div className="bg-white rounded-xl shadow-lg">
          <EmptyState title="No support tickets yet" description="Need help with a transaction or KYC review? Open a ticket and our 24/7 engineers will assist." actionLabel="Open Support Ticket" onAction={() => setCreateOpen(true)} />
        </div>
      ) : (
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
          <div className="lg:col-span-5 bg-white rounded-xl shadow-lg p-5 space-y-3">
            <h2 className="text-sm font-bold text-brand-primary uppercase tracking-wider">My Tickets ({tickets.length})</h2>
            {tickets.map((ticket) => (
              <button
                key={ticket.id}
                type="button"
                onClick={() => setSelectedId(ticket.id)}
                className={`w-full text-left p-4 rounded-xl border transition-all ${
                  selectedTicket?.id === ticket.id ? 'border-brand-accent bg-emerald-50/40' : 'border-slate-100 hover:bg-slate-50'
                }`}
              >
                <div className="flex items-center justify-between gap-2">
                  <span className="font-mono text-xs font-bold text-slate-500">{ticket.id}</span>
                  <Badge variant={badgeVariant(ticket.status)} size="sm" dot>{ticket.status.replace('_', ' ')}</Badge>
                </div>
                <p className="font-semibold text-sm text-brand-primary mt-1">{ticket.subject}</p>
                <div className="flex items-center justify-between text-xs text-slate-400 mt-2">
                  <span>{ticket.category}</span>
                  <span>{formatDate(ticket.created_at, false)}</span>
                </div>
              </button>
            ))}
          </div>

          {selectedTicket && (
            <div className="lg:col-span-7 bg-white rounded-xl shadow-lg flex flex-col min-h-[460px]">
              <div className="p-5 border-b border-slate-100 flex items-center justify-between gap-3">
                <div>
                  <div className="flex items-center gap-2">
                    <MessageSquare size={17} className="text-brand-accent" />
                    <h3 className="font-bold text-brand-primary">{selectedTicket.subject}</h3>
                  </div>
                  <p className="text-xs text-slate-500 mt-0.5">{selectedTicket.id} • {selectedTicket.category}</p>
                </div>
                <Badge variant={badgeVariant(selectedTicket.status)} dot>{selectedTicket.status.replace('_', ' ')}</Badge>
              </div>

              <div className="flex-1 p-5 space-y-4 overflow-y-auto max-h-[380px]">
                {(selectedTicket.messages ?? []).map((msg) => {
                  const isUserMsg =
                    typeof msg.sender === 'string'
                      ? msg.sender === 'user'
                      : !(msg.sender?.is_admin ?? false)
                  return (
                    <div key={msg.id} className={`flex flex-col ${isUserMsg ? 'items-end' : 'items-start'}`}>
                      <div className={`max-w-[82%] rounded-2xl px-4 py-3 text-sm ${isUserMsg ? 'bg-brand-primary text-white rounded-br-sm' : 'bg-slate-100 text-brand-text rounded-bl-sm'}`}>
                        <p>{msg.message}</p>
                      </div>
                      <span className="text-[11px] text-slate-400 mt-1">
                        {isUserMsg ? 'You' : 'SharpKash Support'} • {formatDate(msg.created_at)}
                      </span>
                    </div>
                  )
                })}
              </div>

              <form onSubmit={handleSendReply} className="p-4 border-t border-slate-100 flex gap-2">
                <input
                  type="text"
                  value={replyText}
                  onChange={(e) => setReplyText(e.target.value)}
                  placeholder="Write a reply to support..."
                  className="flex-1 input-field !py-2.5 text-sm"
                />
                <Button type="submit" size="sm" loading={sendingReply} leftIcon={<Send size={15} />}>Send</Button>
              </form>
            </div>
          )}
        </div>
      )}

      <Modal isOpen={createOpen} onClose={() => setCreateOpen(false)} title="Open Support Ticket" size="md">
        <form onSubmit={handleCreateTicket} className="space-y-4">
          {formError && <Alert variant="error" message={formError} onClose={() => setFormError(null)} />}
          <Input label="Subject" value={newTicket.subject} onChange={(e) => setNewTicket({ ...newTicket, subject: e.target.value })} placeholder="Brief summary of your issue" required />
          <Select
            label="Category"
            value={newTicket.category}
            onChange={(e) => setNewTicket({ ...newTicket, category: e.target.value })}
            options={[
              { value: 'transaction', label: 'Wallet & Transfers' },
              { value: 'crypto', label: 'Crypto & USDT' },
              { value: 'flights', label: 'Flight Bookings' },
              { value: 'bills', label: 'Bills & Airtime' },
              { value: 'kyc', label: 'KYC & Verification' },
              { value: 'account', label: 'Account Security' },
              { value: 'general', label: 'General Inquiry' },
            ]}
          />
          <div>
            <label className="block text-sm font-medium text-brand-text mb-1.5">Description</label>
            <textarea rows={4} value={newTicket.description} onChange={(e) => setNewTicket({ ...newTicket, description: e.target.value })} placeholder="Include transaction reference, date, and details..." required className="input-field resize-none" />
          </div>
          <div>
            <label className="block text-sm font-medium text-brand-text mb-1.5">Attachment (Optional Receipt / Screenshot)</label>
            <label className="flex items-center gap-2 px-4 py-3 border border-dashed border-slate-300 rounded-xl cursor-pointer hover:bg-slate-50 text-sm text-slate-600">
              <Paperclip size={16} className="text-brand-accent" />
              <span>{attachmentFile?.name || 'Choose file (PNG, JPG, PDF)'}</span>
              <input type="file" className="hidden" onChange={(e) => setAttachmentFile(e.target.files?.[0] ?? null)} />
            </label>
          </div>
          <Button type="submit" fullWidth loading={submitting}>Submit Support Ticket</Button>
        </form>
      </Modal>
    </div>
  )
}

export default SupportPage
