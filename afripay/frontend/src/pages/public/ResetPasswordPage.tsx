import React, { useState } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { ShieldCheck, Lock, Mail, KeyRound } from 'lucide-react'
import Input from '../../components/ui/Input'
import Button from '../../components/ui/Button'
import Alert from '../../components/ui/Alert'
import authApi from '../../api/auth'
import { toast } from '../../hooks/useToast'
import { getApiErrorMessage } from '../../utils/errors'

const ResetPasswordPage: React.FC = () => {
  const navigate = useNavigate()
  const [searchParams] = useSearchParams()
  const [email, setEmail] = useState(searchParams.get('email') ?? '')
  const [token, setToken] = useState(searchParams.get('token') ?? '')
  const [password, setPassword] = useState('')
  const [confirm, setConfirm] = useState('')
  const [error, setError] = useState<string | null>(null)
  const [loading, setLoading] = useState(false)

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    if (password.length < 8) {
      setError('New password must be at least 8 characters long.')
      return
    }
    if (password !== confirm) {
      setError('Passwords do not match.')
      return
    }
    setLoading(true)
    try {
      const res = await authApi.resetPassword({
        token: token.trim(),
        email: email.trim(),
        password,
        password_confirmation: confirm,
      })
      toast.success('Password Updated', res.data.message || 'You can now sign in with your new password.')
      navigate('/login')
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Unable to reset password. Your token may be invalid or expired.')
      setError(msg)
      toast.error('Reset Failed', msg)
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="min-h-screen gradient-bg flex items-center justify-center p-4">
      <div className="w-full max-w-md bg-white rounded-2xl shadow-2xl p-8">
        <Link to="/" className="flex items-center justify-center gap-2.5 mb-6">
          <div className="w-10 h-10 rounded-xl bg-brand-primary flex items-center justify-center">
            <ShieldCheck size={22} className="text-brand-accent" />
          </div>
          <span className="text-2xl font-extrabold text-brand-primary">
            Sharp<span className="text-brand-accent">Kash</span>
          </span>
        </Link>

        <div className="text-center mb-6">
          <h1 className="text-2xl font-bold text-brand-primary">Reset Password</h1>
          <p className="text-sm text-slate-500 mt-1">Choose a strong new password for your account</p>
        </div>

        {error && <Alert variant="error" message={error} className="mb-4" onClose={() => setError(null)} />}

        <form onSubmit={handleSubmit} className="space-y-4">
          <Input
            label="Email Address"
            type="email"
            leftIcon={<Mail size={16} />}
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            required
          />
          <Input
            label="Reset Token"
            leftIcon={<KeyRound size={16} />}
            value={token}
            onChange={(e) => setToken(e.target.value)}
            placeholder="Paste reset token from email"
            required
          />
          <Input
            label="New Password"
            type="password"
            leftIcon={<Lock size={16} />}
            showPasswordToggle
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            placeholder="Min. 8 characters"
            required
          />
          <Input
            label="Confirm New Password"
            type="password"
            leftIcon={<Lock size={16} />}
            showPasswordToggle
            value={confirm}
            onChange={(e) => setConfirm(e.target.value)}
            placeholder="Confirm new password"
            required
          />
          <Button type="submit" fullWidth size="lg" loading={loading}>
            Reset Password
          </Button>
        </form>
      </div>
    </div>
  )
}

export default ResetPasswordPage
