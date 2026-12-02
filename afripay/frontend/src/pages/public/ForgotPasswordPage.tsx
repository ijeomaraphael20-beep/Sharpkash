import React, { useState } from 'react'
import { Link } from 'react-router-dom'
import { ShieldCheck, Mail, ArrowLeft, CheckCircle } from 'lucide-react'
import Input from '../../components/ui/Input'
import Button from '../../components/ui/Button'
import Alert from '../../components/ui/Alert'
import authApi from '../../api/auth'
import { toast } from '../../hooks/useToast'
import { getApiErrorMessage } from '../../utils/errors'

const ForgotPasswordPage: React.FC = () => {
  const [email, setEmail] = useState('')
  const [submitted, setSubmitted] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [loading, setLoading] = useState(false)

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    setLoading(true)
    try {
      const res = await authApi.forgotPassword(email.trim())
      setSubmitted(true)
      toast.success('Reset Link Sent', res.data.message || `Check ${email} for password reset instructions.`)
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Unable to send password reset instructions.')
      setError(msg)
      toast.error('Request Failed', msg)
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

        {submitted ? (
          <div className="text-center space-y-4">
            <div className="w-14 h-14 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto">
              <CheckCircle size={28} />
            </div>
            <h1 className="text-xl font-bold text-brand-primary">Check Your Email</h1>
            <p className="text-sm text-slate-600">
              We&apos;ve sent a secure password reset link to <strong>{email}</strong>. The link expires in 30 minutes.
            </p>
            <Link to="/reset-password" className="block">
              <Button fullWidth>Enter Reset Token</Button>
            </Link>
            <Link
              to="/login"
              className="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-accent hover:text-emerald-600"
            >
              <ArrowLeft size={15} /> Back to Login
            </Link>
          </div>
        ) : (
          <>
            <div className="text-center mb-6">
              <h1 className="text-2xl font-bold text-brand-primary">Forgot Password?</h1>
              <p className="text-sm text-slate-500 mt-1">
                Enter your registered email and we&apos;ll send reset instructions.
              </p>
            </div>

            {error && <Alert variant="error" message={error} className="mb-4" onClose={() => setError(null)} />}

            <form onSubmit={handleSubmit} className="space-y-4">
              <Input
                label="Email Address"
                type="email"
                leftIcon={<Mail size={18} />}
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                placeholder="you@example.com"
                required
              />
              <Button type="submit" fullWidth size="lg" loading={loading}>
                Send Reset Link
              </Button>
            </form>

            <div className="text-center mt-6">
              <Link
                to="/login"
                className="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-accent hover:text-emerald-600"
              >
                <ArrowLeft size={15} /> Back to Sign In
              </Link>
            </div>
          </>
        )}
      </div>
    </div>
  )
}

export default ForgotPasswordPage
