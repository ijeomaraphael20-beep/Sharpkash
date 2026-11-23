import React, { useState } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Search, ShieldCheck, ShieldX, UserCheck, UserX, Eye } from 'lucide-react'
import PageHeader from '../../components/common/PageHeader'
import EmptyState from '../../components/common/EmptyState'
import ErrorMessage from '../../components/common/ErrorMessage'
import Input from '../../components/ui/Input'
import Select from '../../components/ui/Select'
import Badge from '../../components/ui/Badge'
import Button from '../../components/ui/Button'
import Modal from '../../components/ui/Modal'
import Spinner from '../../components/ui/Spinner'
import adminApi from '../../api/admin'
import { formatDate } from '../../utils/format'
import { getApiErrorMessage } from '../../utils/errors'
import { toast } from '../../hooks/useToast'
import type { User } from '../../types'

const AdminUsersPage: React.FC = () => {
  const queryClient = useQueryClient()
  const [search, setSearch] = useState('')
  const [kycFilter, setKycFilter] = useState('')
  const [page, setPage] = useState(1)
  const [selectedUser, setSelectedUser] = useState<User | null>(null)
  const [busyId, setBusyId] = useState<string | null>(null)

  const usersQuery = useQuery({
    queryKey: ['admin', 'users', { page, search, kycFilter }],
    queryFn: async () => {
      const res = await adminApi.getUsers({
        page,
        search: search || undefined,
        kyc_status: kycFilter || undefined,
      })
      return res.data.data
    },
  })

  const users = usersQuery.data?.data ?? []

  const toggleStatus = async (u: User) => {
    setBusyId(u.id)
    try {
      if (u.is_active) await adminApi.suspendUser(u.id, 'Admin review')
      else await adminApi.activateUser(u.id)
      queryClient.invalidateQueries({ queryKey: ['admin', 'users'] })
      toast.success(u.is_active ? 'User Suspended' : 'User Activated', `${u.first_name} ${u.last_name} status updated.`)
    } catch (err) {
      toast.error('Action Failed', getApiErrorMessage(err, 'Could not update user account status.'))
    } finally {
      setBusyId(null)
    }
  }

  const updateKyc = async (u: User, decision: 'verified' | 'rejected') => {
    setBusyId(u.id)
    try {
      if (decision === 'verified') await adminApi.approveKyc(u.id)
      else await adminApi.rejectKyc(u.id, 'Document unclear')
      queryClient.invalidateQueries({ queryKey: ['admin', 'users'] })
      queryClient.invalidateQueries({ queryKey: ['admin', 'kyc'] })
      toast.success(`KYC ${decision === 'verified' ? 'Approved' : 'Rejected'}`, `${u.first_name} ${u.last_name}`)
    } catch (err) {
      toast.error('KYC Update Failed', getApiErrorMessage(err, 'Could not update user KYC status.'))
    } finally {
      setBusyId(null)
    }
  }

  return (
    <div className="space-y-6">
      <PageHeader title="User Management" subtitle="Search users, manage account suspensions, and approve KYC levels" />

      <div className="bg-white rounded-xl shadow-lg p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
        <div className="md:col-span-2">
          <Input
            placeholder="Search by name, email, or phone..."
            leftIcon={<Search size={16} />}
            value={search}
            onChange={(e) => {
              setSearch(e.target.value)
              setPage(1)
            }}
          />
        </div>
        <Select
          value={kycFilter}
          onChange={(e) => {
            setKycFilter(e.target.value)
            setPage(1)
          }}
          placeholder="All KYC Statuses"
          options={[
            { value: 'verified', label: 'Verified' },
            { value: 'pending', label: 'Pending' },
            { value: 'unverified', label: 'Unverified' },
            { value: 'rejected', label: 'Rejected' },
          ]}
        />
      </div>

      {usersQuery.isLoading ? (
        <div className="bg-white rounded-xl shadow-lg p-12 flex justify-center"><Spinner size="lg" /></div>
      ) : usersQuery.isError ? (
        <ErrorMessage title="Unable to Load Users" message="Could not fetch users from the admin API." onRetry={() => usersQuery.refetch()} />
      ) : users.length === 0 ? (
        <div className="bg-white rounded-xl shadow-lg">
          <EmptyState title="No matching users" description="Adjust your search term or KYC filter to view customers." />
        </div>
      ) : (
        <div className="bg-white rounded-xl shadow-lg overflow-hidden">
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="bg-slate-50 border-b border-slate-100 text-left text-xs uppercase text-slate-500">
                  <th className="px-4 py-3.5">User</th>
                  <th className="px-4 py-3.5">Phone</th>
                  <th className="px-4 py-3.5">KYC Status</th>
                  <th className="px-4 py-3.5">Account</th>
                  <th className="px-4 py-3.5">Joined</th>
                  <th className="px-4 py-3.5 text-right">Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-50">
                {users.map((u) => (
                  <tr key={u.id} className="hover:bg-slate-50">
                    <td className="px-4 py-3.5">
                      <p className="font-bold text-brand-primary">{u.first_name} {u.last_name}</p>
                      <p className="text-xs text-slate-500">{u.email}</p>
                    </td>
                    <td className="px-4 py-3.5 font-mono text-xs">{u.phone}</td>
                    <td className="px-4 py-3.5">
                      <Badge variant={u.kyc_status === 'verified' ? 'success' : u.kyc_status === 'pending' ? 'pending' : 'danger'} dot>
                        Tier {u.kyc_level} • {u.kyc_status}
                      </Badge>
                    </td>
                    <td className="px-4 py-3.5">
                      <Badge variant={u.is_active ? 'success' : 'danger'}>{u.is_active ? 'Active' : 'Suspended'}</Badge>
                    </td>
                    <td className="px-4 py-3.5 text-xs text-slate-500">{formatDate(u.created_at, false)}</td>
                    <td className="px-4 py-3.5">
                      <div className="flex items-center justify-end gap-1.5">
                        <Button size="sm" variant="ghost" onClick={() => setSelectedUser(u)} title="View"><Eye size={14} /></Button>
                        {u.kyc_status !== 'verified' && (
                          <Button size="sm" loading={busyId === u.id} onClick={() => updateKyc(u, 'verified')} title="Approve KYC"><ShieldCheck size={14} /></Button>
                        )}
                        {u.kyc_status === 'pending' && (
                          <Button size="sm" variant="danger" loading={busyId === u.id} onClick={() => updateKyc(u, 'rejected')} title="Reject KYC"><ShieldX size={14} /></Button>
                        )}
                        <Button size="sm" variant={u.is_active ? 'danger' : 'secondary'} loading={busyId === u.id} onClick={() => toggleStatus(u)} title={u.is_active ? 'Suspend' : 'Activate'}>
                          {u.is_active ? <UserX size={14} /> : <UserCheck size={14} />}
                        </Button>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}

      <Modal isOpen={!!selectedUser} onClose={() => setSelectedUser(null)} title="User Profile Details" size="md">
        {selectedUser && (
          <div className="space-y-3 text-sm">
            <div className="p-4 bg-slate-50 rounded-xl space-y-2">
              <div className="flex justify-between"><span className="text-slate-500">Full Name</span><span className="font-bold">{selectedUser.first_name} {selectedUser.last_name}</span></div>
              <div className="flex justify-between"><span className="text-slate-500">Email</span><span>{selectedUser.email}</span></div>
              <div className="flex justify-between"><span className="text-slate-500">Phone</span><span>{selectedUser.phone}</span></div>
              <div className="flex justify-between"><span className="text-slate-500">Referral Code</span><span className="font-mono">{selectedUser.referral_code}</span></div>
              <div className="flex justify-between"><span className="text-slate-500">KYC Level</span><span>Tier {selectedUser.kyc_level} ({selectedUser.kyc_status})</span></div>
            </div>
            <div className="flex justify-end">
              <Button variant="ghost" onClick={() => setSelectedUser(null)}>Close</Button>
            </div>
          </div>
        )}
      </Modal>
    </div>
  )
}

export default AdminUsersPage
