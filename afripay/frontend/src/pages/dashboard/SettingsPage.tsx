import React, { useState, useEffect } from 'react'
import { useLocation } from 'react-router-dom'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { User, ShieldCheck, Lock, Bell, Building2, History, Upload, Trash2 } from 'lucide-react'
import PageHeader from '../../components/common/PageHeader'
import EmptyState from '../../components/common/EmptyState'
import ErrorMessage from '../../components/common/ErrorMessage'
import Tabs from '../../components/ui/Tabs'
import Input from '../../components/ui/Input'
import Select from '../../components/ui/Select'
import Button from '../../components/ui/Button'
import Badge from '../../components/ui/Badge'
import Alert from '../../components/ui/Alert'
import Spinner from '../../components/ui/Spinner'
import { useAuth } from '../../hooks/useAuth'
import authApi from '../../api/auth'
import kycApi from '../../api/kyc'
import walletsApi from '../../api/wallets'
import { getApiErrorMessage } from '../../utils/errors'
import { toast } from '../../hooks/useToast'

const SettingsPage: React.FC = () => {
  const location = useLocation()
  const queryClient = useQueryClient()
  const { user } = useAuth()
  const [activeTab, setActiveTab] = useState('profile')
  const [error, setError] = useState<string | null>(null)
  const [submitting, setSubmitting] = useState(false)

  useEffect(() => {
    const state = location.state as { tab?: string } | null
    if (state?.tab) setActiveTab(state.tab)
  }, [location.state])

  const [profile, setProfile] = useState({
    first_name: user?.first_name ?? '',
    last_name: user?.last_name ?? '',
    email: user?.email ?? '',
    phone: user?.phone ?? '',
  })

  useEffect(() => {
    if (user) {
      setProfile({
        first_name: user.first_name,
        last_name: user.last_name,
        email: user.email,
        phone: user.phone,
      })
    }
  }, [user])

  const kycQuery = useQuery({
    queryKey: ['kyc', 'status'],
    queryFn: async () => {
      const res = await kycApi.getStatus()
      return res.data.data
    },
  })

  const banksQuery = useQuery({
    queryKey: ['bank-accounts'],
    queryFn: async () => {
      const res = await walletsApi.getBankAccounts()
      return res.data.data
    },
  })

  const [kycDocType, setKycDocType] = useState('passport')
  const [bvn, setBvn] = useState('')
  const [docFile, setDocFile] = useState<File | null>(null)
  const [passwords, setPasswords] = useState({ current_password: '', password: '', password_confirmation: '' })
  const [twoFaEnabled, setTwoFaEnabled] = useState(false)
  const [prefs, setPrefs] = useState({
    email_transactions: true,
    sms_alerts: true,
    crypto_price_alerts: true,
    marketing_updates: false,
  })
  const [newBank, setNewBank] = useState({ bank_name: 'Access Bank', account_number: '', account_name: '' })

  const handleSaveProfile = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    setSubmitting(true)
    try {
      await kycApi.updateProfile({
        first_name: profile.first_name.trim(),
        last_name: profile.last_name.trim(),
        phone: profile.phone.trim(),
      })
      queryClient.invalidateQueries({ queryKey: ['auth', 'me'] })
      toast.success('Profile Saved', 'Your personal details have been updated.')
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Unable to update profile.')
      setError(msg)
      toast.error('Update Failed', msg)
    } finally {
      setSubmitting(false)
    }
  }

  const handleResendVerification = async () => {
    setError(null)
    setSubmitting(true)
    try {
      const res = await authApi.resendVerification()
      queryClient.invalidateQueries({ queryKey: ['auth', 'me'] })
      toast.success('Email Verification', res.data.message || 'Verification email sent.')
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Unable to verify email right now.')
      setError(msg)
      toast.error('Verification Failed', msg)
    } finally {
      setSubmitting(false)
    }
  }

  const handleSubmitKyc = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    const cleanBvn = bvn.replace(/\D/g, '')
    if (!cleanBvn && !docFile) {
      setError('Please enter your 11-digit BVN/NIN or upload an ID document.')
      return
    }
    if (cleanBvn && cleanBvn.length !== 11) {
      setError('BVN / NIN must be exactly 11 digits.')
      return
    }
    setSubmitting(true)
    try {
      let message = 'Your identity details have been submitted for review.'
      if (cleanBvn) {
        const kycRes = await kycApi.submitTier1({ bvn: cleanBvn })
        const status = kycRes.data.data?.status
        if (status === 'approved') {
          message = 'Your KYC Tier 1 verification was approved immediately!'
        }
      }
      if (docFile) {
        const fd = new FormData()
        fd.append('document_type', kycDocType)
        fd.append('document', docFile)
        await kycApi.uploadDocument(fd)
      }
      queryClient.invalidateQueries({ queryKey: ['kyc', 'status'] })
      queryClient.invalidateQueries({ queryKey: ['auth', 'me'] })
      setDocFile(null)
      setBvn('')
      toast.success('KYC Submitted', message)
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Unable to submit KYC documents.')
      setError(msg)
      toast.error('KYC Submission Failed', msg)
    } finally {
      setSubmitting(false)
    }
  }

  const handleChangePassword = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    if (passwords.password !== passwords.password_confirmation) {
      setError('New passwords do not match.')
      return
    }
    setSubmitting(true)
    try {
      await authApi.changePassword(passwords)
      toast.success('Password Changed', 'Your account password has been updated.')
      setPasswords({ current_password: '', password: '', password_confirmation: '' })
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Unable to update password.')
      setError(msg)
      toast.error('Password Update Failed', msg)
    } finally {
      setSubmitting(false)
    }
  }

  const handleToggle2FA = async () => {
    setError(null)
    setSubmitting(true)
    try {
      await kycApi.enable2FA()
      setTwoFaEnabled((v) => !v)
      toast.success('2FA Updated', 'Two-factor authentication settings updated.')
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Unable to update 2FA configuration.')
      setError(msg)
      toast.error('2FA Update Failed', msg)
    } finally {
      setSubmitting(false)
    }
  }

  const handleUpdatePref = async (key: keyof typeof prefs, checked: boolean) => {
    const previous = prefs
    const next = { ...prefs, [key]: checked }
    setPrefs(next)
    try {
      await kycApi.updateNotificationPreferences(next)
      toast.success('Preferences Updated')
    } catch (err) {
      setPrefs(previous)
      toast.error('Update Failed', getApiErrorMessage(err, 'Could not save notification preferences.'))
    }
  }

  const handleAddBank = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    if (newBank.account_number.trim().length < 10) {
      setError('Enter a 10-digit NUBAN account number.')
      return
    }
    setSubmitting(true)
    try {
      await walletsApi.addBankAccount({
        bank_name: newBank.bank_name,
        account_number: newBank.account_number.trim(),
        account_name: newBank.account_name.trim(),
      })
      queryClient.invalidateQueries({ queryKey: ['bank-accounts'] })
      setNewBank({ ...newBank, account_number: '' })
      toast.success('Bank Linked', `${newBank.bank_name} account added for withdrawals.`)
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Unable to link bank account.')
      setError(msg)
      toast.error('Bank Link Failed', msg)
    } finally {
      setSubmitting(false)
    }
  }

  const handleDeleteBank = async (id: string, name: string) => {
    try {
      await walletsApi.deleteBankAccount(id)
      queryClient.invalidateQueries({ queryKey: ['bank-accounts'] })
      toast.info('Bank Removed', `${name} removed from withdrawal accounts.`)
    } catch (err) {
      toast.error('Delete Failed', getApiErrorMessage(err, 'Could not remove bank account.'))
    }
  }

  const banks = banksQuery.data ?? []
  const kycStatus = kycQuery.data?.status ?? user?.kyc_status ?? 'unverified'
  const kycLevel = kycQuery.data?.level ?? user?.kyc_level ?? 0

  return (
    <div className="space-y-6">
      <PageHeader
        title="Account Settings"
        subtitle="Manage your profile, KYC compliance tier, 2FA security, and linked banks"
      />

      <div className="bg-white rounded-xl shadow-lg p-6">
        <Tabs
          activeTab={activeTab}
          onChange={(tab) => {
            setActiveTab(tab)
            setError(null)
          }}
          className="mb-6 overflow-x-auto"
          tabs={[
            { id: 'profile', label: 'Profile', icon: <User size={15} /> },
            { id: 'kyc', label: 'KYC Verification', icon: <ShieldCheck size={15} /> },
            { id: 'security', label: 'Security', icon: <Lock size={15} /> },
            { id: 'notifications', label: 'Notifications', icon: <Bell size={15} /> },
            { id: 'banks', label: 'Bank Accounts', icon: <Building2 size={15} /> },
            { id: 'history', label: 'Login History', icon: <History size={15} /> },
          ]}
        />

        {error && <Alert variant="error" message={error} className="mb-5" onClose={() => setError(null)} />}

        {activeTab === 'profile' && (
          <form onSubmit={handleSaveProfile} className="max-w-xl space-y-4">
            {user && user.email_verified === false && (
              <div className="p-4 rounded-xl bg-amber-50 border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                  <p className="text-sm font-bold text-amber-900">Email Not Verified</p>
                  <p className="text-xs text-amber-800">Verify your email address to unlock wallet funding, transfers, bills, and trading.</p>
                </div>
                <Button type="button" size="sm" loading={submitting} onClick={handleResendVerification}>
                  Verify Email Now
                </Button>
              </div>
            )}
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <Input label="First Name" value={profile.first_name} onChange={(e) => setProfile({ ...profile, first_name: e.target.value })} required />
              <Input label="Last Name" value={profile.last_name} onChange={(e) => setProfile({ ...profile, last_name: e.target.value })} required />
            </div>
            <Input label="Email Address" value={profile.email} disabled helperText="Contact support to change verified email" />
            <Input label="Phone Number" value={profile.phone} onChange={(e) => setProfile({ ...profile, phone: e.target.value })} required />
            <Button type="submit" loading={submitting}>Save Profile Changes</Button>
          </form>
        )}

        {activeTab === 'kyc' && (
          <div className="max-w-xl space-y-5">
            <div className="flex items-center justify-between p-4 rounded-xl bg-slate-50 border border-slate-200">
              <div>
                <p className="text-sm font-bold text-brand-primary">Current Tier: KYC Tier {kycLevel}</p>
                <p className="text-xs text-slate-500">Status: {kycStatus}</p>
              </div>
              <Badge variant={kycStatus === 'verified' ? 'success' : kycStatus === 'rejected' ? 'danger' : 'pending'} dot>
                {kycStatus}
              </Badge>
            </div>

            <form onSubmit={handleSubmitKyc} className="space-y-4">
              <Input
                label="BVN or NIN (11 Digits)"
                value={bvn}
                onChange={(e) => setBvn(e.target.value)}
                placeholder="12345678901"
                helperText="Sandbox tip: use an 11-digit BVN starting with 1234 (e.g. 12345678901) for instant Tier 1 approval."
              />
              <Select
                label="Government ID Document Type"
                value={kycDocType}
                onChange={(e) => setKycDocType(e.target.value)}
                options={[
                  { value: 'passport', label: 'International Passport' },
                  { value: 'national_id', label: 'National ID Card / NIN Slip' },
                  { value: 'drivers_license', label: 'Driver’s License' },
                  { value: 'utility_bill', label: 'Proof of Address (Utility Bill)' },
                ]}
              />
              <div>
                <label className="block text-sm font-medium text-brand-text mb-1.5">Upload Document Scan</label>
                <label className="flex flex-col items-center justify-center p-6 border-2 border-dashed border-slate-300 rounded-xl cursor-pointer hover:bg-slate-50">
                  <Upload size={24} className="text-brand-accent mb-2" />
                  <span className="text-sm font-medium text-brand-primary">
                    {docFile?.name || 'Click to upload ID document (JPG, PNG, PDF)'}
                  </span>
                  <input type="file" className="hidden" onChange={(e) => setDocFile(e.target.files?.[0] ?? null)} />
                </label>
              </div>
              <Button type="submit" loading={submitting}>Submit for Verification</Button>
            </form>
          </div>
        )}

        {activeTab === 'security' && (
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <form onSubmit={handleChangePassword} className="space-y-4">
              <h3 className="font-bold text-brand-primary">Change Password</h3>
              <Input label="Current Password" type="password" showPasswordToggle value={passwords.current_password} onChange={(e) => setPasswords({ ...passwords, current_password: e.target.value })} required />
              <Input label="New Password" type="password" showPasswordToggle value={passwords.password} onChange={(e) => setPasswords({ ...passwords, password: e.target.value })} required />
              <Input label="Confirm New Password" type="password" showPasswordToggle value={passwords.password_confirmation} onChange={(e) => setPasswords({ ...passwords, password_confirmation: e.target.value })} required />
              <Button type="submit" loading={submitting}>Update Password</Button>
            </form>

            <div className="p-6 rounded-xl bg-slate-50 border border-slate-200 space-y-4 h-fit">
              <div className="flex items-center justify-between">
                <h3 className="font-bold text-brand-primary">Two-Factor Authentication (2FA)</h3>
                <Badge variant={twoFaEnabled ? 'success' : 'neutral'}>{twoFaEnabled ? 'Enabled' : 'Disabled'}</Badge>
              </div>
              <p className="text-sm text-slate-600">
                Protect withdrawals, USDT transfers, and logins with TOTP codes from Google Authenticator or Authy.
              </p>
              <Button variant={twoFaEnabled ? 'danger' : 'primary'} loading={submitting} onClick={handleToggle2FA}>
                {twoFaEnabled ? 'Disable 2FA' : 'Enable 2FA Protection'}
              </Button>
            </div>
          </div>
        )}

        {activeTab === 'notifications' && (
          <div className="max-w-xl space-y-4">
            {[
              { key: 'email_transactions' as const, label: 'Email Transaction Receipts', desc: 'Receive instant email receipts for every debit and credit.' },
              { key: 'sms_alerts' as const, label: 'SMS Security Alerts', desc: 'Real-time SMS alerts for logins, withdrawals, and meter tokens.' },
              { key: 'crypto_price_alerts' as const, label: 'Crypto Market Volatility Alerts', desc: 'Notify when BTC or ETH moves more than 5% in 24h.' },
              { key: 'marketing_updates' as const, label: 'Product & Cashback Promotions', desc: 'Occasional announcements about new countries and bonuses.' },
            ].map((item) => (
              <label key={item.key} className="flex items-center justify-between p-4 rounded-xl border border-slate-100 hover:bg-slate-50 cursor-pointer">
                <div>
                  <p className="font-semibold text-sm text-brand-primary">{item.label}</p>
                  <p className="text-xs text-slate-500">{item.desc}</p>
                </div>
                <input
                  type="checkbox"
                  checked={prefs[item.key]}
                  onChange={(e) => handleUpdatePref(item.key, e.target.checked)}
                  className="w-5 h-5 rounded text-brand-accent focus:ring-brand-accent"
                />
              </label>
            ))}
          </div>
        )}

        {activeTab === 'banks' && (
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <div className="space-y-3">
              <h3 className="font-bold text-brand-primary">Linked Withdrawal Accounts</h3>
              {banksQuery.isLoading ? (
                <div className="py-8 flex justify-center"><Spinner size="md" /></div>
              ) : banksQuery.isError ? (
                <ErrorMessage title="Banks Unavailable" message="Could not load your linked bank accounts." onRetry={() => banksQuery.refetch()} />
              ) : banks.length === 0 ? (
                <EmptyState title="No bank accounts linked" description="Add a bank account on the right to enable NGN withdrawals." className="py-6" />
              ) : (
                banks.map((b) => (
                  <div key={b.id} className="p-4 rounded-xl border border-slate-200 flex items-center justify-between">
                    <div>
                      <p className="font-bold text-sm text-brand-primary">{b.bank_name}</p>
                      <p className="font-mono text-xs text-slate-600">{b.account_number} • {b.account_name}</p>
                    </div>
                    <div className="flex items-center gap-2">
                      {b.is_default && <Badge variant="success" size="sm">Primary</Badge>}
                      <button
                        type="button"
                        onClick={() => handleDeleteBank(b.id, b.bank_name)}
                        className="p-1.5 text-slate-400 hover:text-red-500 transition-colors"
                      >
                        <Trash2 size={16} />
                      </button>
                    </div>
                  </div>
                ))
              )}
            </div>

            <form onSubmit={handleAddBank} className="space-y-4">
              <h3 className="font-bold text-brand-primary">Link New Bank Account</h3>
              <Select
                label="Bank"
                value={newBank.bank_name}
                onChange={(e) => setNewBank({ ...newBank, bank_name: e.target.value })}
                options={[
                  { value: 'Access Bank', label: 'Access Bank' },
                  { value: 'Guaranty Trust Bank', label: 'Guaranty Trust Bank (GTBank)' },
                  { value: 'Zenith Bank', label: 'Zenith Bank' },
                  { value: 'First Bank of Nigeria', label: 'First Bank of Nigeria' },
                  { value: 'United Bank for Africa', label: 'UBA' },
                  { value: 'Kuda Bank', label: 'Kuda Microfinance Bank' },
                ]}
              />
              <Input label="Account Number (10 digits)" value={newBank.account_number} onChange={(e) => setNewBank({ ...newBank, account_number: e.target.value })} placeholder="0123456789" required />
              <Input label="Account Holder Name" value={newBank.account_name} onChange={(e) => setNewBank({ ...newBank, account_name: e.target.value })} placeholder="Full legal name" required />
              <Button type="submit" loading={submitting}>Link Bank Account</Button>
            </form>
          </div>
        )}

        {activeTab === 'history' && (
          <EmptyState
            title="Active Session Authenticated"
            description="Detailed multi-device session telemetry is synced from the SharpKash security audit log."
            className="py-8"
          />
        )}
      </div>
    </div>
  )
}

export default SettingsPage
