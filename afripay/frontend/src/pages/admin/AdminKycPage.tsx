import React, { useState } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { FileText, CheckCircle, XCircle, Eye } from 'lucide-react'
import PageHeader from '../../components/common/PageHeader'
import EmptyState from '../../components/common/EmptyState'
import ErrorMessage from '../../components/common/ErrorMessage'
import Badge from '../../components/ui/Badge'
import Button from '../../components/ui/Button'
import Modal from '../../components/ui/Modal'
import Spinner from '../../components/ui/Spinner'
import adminApi, { type AdminKycItem } from '../../api/admin'
import { formatDate } from '../../utils/format'
import { getApiErrorMessage } from '../../utils/errors'
import { toast } from '../../hooks/useToast'

const AdminKycPage: React.FC = () => {
  const queryClient = useQueryClient()
  const [viewing, setViewing] = useState<AdminKycItem | null>(null)
  const [rejectReason, setRejectReason] = useState('')
  const [submitting, setSubmitting] = useState(false)

  const kycQuery = useQuery({
    queryKey: ['admin', 'kyc'],
    queryFn: async () => {
      const res = await adminApi.getKycQueue({ page: 1 })
      return res.data.data
    },
  })

  const queue = kycQuery.data?.data ?? []

  const handleDecision = async (item: AdminKycItem, decision: 'approved' | 'rejected') => {
    setSubmitting(true)
    try {
      if (decision === 'approved') {
        await adminApi.approveKyc(item.user.id)
      } else {
        await adminApi.rejectKyc(item.user.id, rejectReason.trim() || 'Document verification failed')
      }
      queryClient.invalidateQueries({ queryKey: ['admin', 'kyc'] })
      queryClient.invalidateQueries({ queryKey: ['admin', 'users'] })
      setViewing(null)
      setRejectReason('')
      toast.success(
        `KYC ${decision === 'approved' ? 'Approved' : 'Rejected'}`,
        `${item.user.first_name} ${item.user.last_name} updated.`
      )
    } catch (err) {
      toast.error('Review Failed', getApiErrorMessage(err, 'Could not submit KYC decision.'))
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="KYC Compliance Queue"
        subtitle="Inspect identity documents, BVN/NIN matches, and approve tier upgrades"
        badge={<Badge variant="pending">{queue.filter((q) => q.status === 'pending').length} Pending</Badge>}
      />

      {kycQuery.isLoading ? (
        <div className="bg-white rounded-xl shadow-lg p-12 flex justify-center"><Spinner size="lg" /></div>
      ) : kycQuery.isError ? (
        <ErrorMessage title="KYC Queue Unavailable" message="Could not fetch pending KYC verifications." onRetry={() => kycQuery.refetch()} />
      ) : queue.length === 0 ? (
        <div className="bg-white rounded-xl shadow-lg">
          <EmptyState title="KYC queue is clear" description="All submitted identity verification requests have been processed." />
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
          {queue.map((item) => (
            <div key={item.id} className="bg-white rounded-xl shadow-lg p-5 border border-slate-100 space-y-4">
              <div className="flex items-start justify-between gap-2">
                <div>
                  <h3 className="font-bold text-brand-primary">{item.user.first_name} {item.user.last_name}</h3>
                  <p className="text-xs text-slate-500">{item.user.email}</p>
                </div>
                <Badge variant={item.status === 'approved' ? 'success' : item.status === 'rejected' ? 'danger' : 'pending'} dot>
                  {item.status}
                </Badge>
              </div>

              <div className="bg-slate-50 rounded-xl p-3.5 text-xs space-y-1.5">
                <div className="flex justify-between"><span className="text-slate-500">Target Tier</span><span className="font-semibold">Tier {item.requested_tier}</span></div>
                <div className="flex justify-between"><span className="text-slate-500">Documents</span><span className="font-semibold">{item.documents.length} uploaded</span></div>
                <div className="flex justify-between"><span className="text-slate-500">Submitted</span><span>{formatDate(item.created_at, false)}</span></div>
              </div>

              <Button size="sm" variant="secondary" fullWidth leftIcon={<Eye size={15} />} onClick={() => setViewing(item)}>
                Inspect Document &amp; Review
              </Button>
            </div>
          ))}
        </div>
      )}

      <Modal isOpen={!!viewing} onClose={() => setViewing(null)} title="KYC Document Viewer" size="lg">
        {viewing && (
          <div className="space-y-5">
            <div className="bg-brand-primary text-white rounded-xl p-5 flex items-center justify-between">
              <div>
                <p className="font-bold text-lg">{viewing.user.first_name} {viewing.user.last_name}</p>
                <p className="text-xs text-slate-300">{viewing.user.email} • {viewing.user.phone}</p>
              </div>
              <Badge variant="info">Tier {viewing.requested_tier} Request</Badge>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              {viewing.documents.length === 0 ? (
                <p className="text-sm text-slate-500 col-span-2 text-center py-6">No document files attached to this submission.</p>
              ) : (
                viewing.documents.map((doc) => (
                  <div key={doc.id} className="border-2 border-dashed border-slate-200 rounded-xl p-6 text-center bg-slate-50">
                    <FileText size={36} className="text-brand-secondary mx-auto mb-2" />
                    <p className="text-sm font-bold text-brand-primary capitalize">{doc.type.replace('_', ' ')}</p>
                    <p className="text-xs text-slate-500 mt-1">Uploaded {formatDate(doc.created_at, false)}</p>
                  </div>
                ))
              )}
            </div>

            <div>
              <label className="block text-xs font-semibold text-slate-600 mb-1">
                Rejection Note (Required if rejecting)
              </label>
              <input
                type="text"
                value={rejectReason}
                onChange={(e) => setRejectReason(e.target.value)}
                placeholder="e.g. Blurry ID corner or expired document"
                className="input-field text-sm"
              />
            </div>

            <div className="flex gap-3">
              <Button variant="danger" fullWidth loading={submitting} leftIcon={<XCircle size={16} />} onClick={() => handleDecision(viewing, 'rejected')}>
                Reject Submission
              </Button>
              <Button fullWidth loading={submitting} leftIcon={<CheckCircle size={16} />} onClick={() => handleDecision(viewing, 'approved')}>
                Approve Tier {viewing.requested_tier}
              </Button>
            </div>
          </div>
        )}
      </Modal>
    </div>
  )
}

export default AdminKycPage
