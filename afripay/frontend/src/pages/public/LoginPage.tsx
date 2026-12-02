import React, { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { ShieldCheck, Mail, Phone, Lock, ArrowRight } from 'lucide-react'
import Input from '../../components/ui/Input'
import Button from '../../components/ui/Button'
import Alert from '../../components/ui/Alert'
import { useAuth } from '../../hooks/useAuth'
import { toast } from '../../hooks/useToast'
import { getApiErrorMessage } from '../../utils/errors'

const LoginPage: React.FC = () => {
  const navigate = useNavigate()
  const { login, isLoggingIn } = useAuth()
  const [loginMethod, setLoginMethod] = useState<'email' | 'phone'>('email')
  const [identifier, setIdentifier] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState<string | null>(null)

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    if (!identifier.trim() || password.length < 6) {
      setError('Please provide your credentials and a password of at least 6 characters.')
      return
    }
    try {
      const res = await login(
        loginMethod === 'email'
          ? { email: identifier.trim(), password }
          : { phone: identifier.trim(), password }
      )
      const signedInUser = res.data.data.user
      toast.success('Welcome Back!', 'Signed in to your SharpKash account.')
      navigate(
        signedInUser.role === 'admin' || signedInUser.role === 'super_admin'
          ? '/admin'
          : '/dashboard'
      )
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Invalid credentials. Please check your details and try again.')
      setError(msg)
      toast.error('Sign In Failed', msg)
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
          <h1 className="text-2xl font-bold text-brand-primary">Welcome Back</h1>
          <p className="text-sm text-slate-500 mt-1">Sign in to access your multi-currency account</p>
        </div>

        <div className="grid grid-cols-2 bg-slate-100 rounded-xl p-1 mb-5">
          <button
            type="button"
            onClick={() => {
              setLoginMethod('email')
              setIdentifier('')
              setError(null)
            }}
            className={`py-2 rounded-lg text-sm font-semibold transition-all ${
              loginMethod === 'email' ? 'bg-white shadow text-brand-primary' : 'text-slate-500'
            }`}
          >
            Email Address
          </button>
          <button
            type="button"
            onClick={() => {
              setLoginMethod('phone')
              setIdentifier('')
              setError(null)
            }}
            className={`py-2 rounded-lg text-sm font-semibold transition-all ${
              loginMethod === 'phone' ? 'bg-white shadow text-brand-primary' : 'text-slate-500'
            }`}
          >
            Phone Number
          </button>
        </div>

        {error && <Alert variant="error" message={error} className="mb-4" onClose={() => setError(null)} />}

        <form onSubmit={handleSubmit} className="space-y-4">
          <Input
            label={loginMethod === 'email' ? 'Email Address' : 'Phone Number'}
            type={loginMethod === 'email' ? 'email' : 'tel'}
            leftIcon={loginMethod === 'email' ? <Mail size={18} /> : <Phone size={18} />}
            value={identifier}
            onChange={(e) => setIdentifier(e.target.value)}
            placeholder={loginMethod === 'email' ? 'you@example.com' : '+234 803 123 4567'}
            required
          />

          <Input
            label="Password"
            type="password"
            leftIcon={<Lock size={18} />}
            showPasswordToggle
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            placeholder="Enter your password"
            required
          />

          <div className="flex items-center justify-between text-sm">
            <label className="flex items-center gap-2 text-slate-600 cursor-pointer">
              <input type="checkbox" className="rounded border-gray-300 text-brand-accent focus:ring-brand-accent" />
              Remember me
            </label>
            <Link to="/forgot-password" className="font-semibold text-brand-accent hover:text-emerald-600">
              Forgot password?
            </Link>
          </div>

          <Button type="submit" fullWidth size="lg" loading={isLoggingIn} rightIcon={<ArrowRight size={17} />}>
            Sign In
          </Button>
        </form>

        <p className="text-center text-sm text-slate-600 mt-6">
          Don&apos;t have an SharpKash account?{' '}
          <Link to="/register" className="font-bold text-brand-accent hover:text-emerald-600">
            Get Started
          </Link>
        </p>
      </div>
    </div>
  )
}

export default LoginPage
