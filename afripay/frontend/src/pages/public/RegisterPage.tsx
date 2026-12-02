import React, { useState } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { ShieldCheck, User, Mail, Phone, Lock, Gift, ArrowRight } from 'lucide-react'
import Input from '../../components/ui/Input'
import Select from '../../components/ui/Select'
import Button from '../../components/ui/Button'
import Alert from '../../components/ui/Alert'
import { useAuth } from '../../hooks/useAuth'
import { toast } from '../../hooks/useToast'
import { getApiErrorMessage } from '../../utils/errors'

const AFRICAN_COUNTRIES = [
  { value: 'NG', label: 'Nigeria (+234)' },
  { value: 'GH', label: 'Ghana (+233)' },
  { value: 'KE', label: 'Kenya (+254)' },
  { value: 'ZA', label: 'South Africa (+27)' },
  { value: 'UG', label: 'Uganda (+256)' },
  { value: 'TZ', label: 'Tanzania (+255)' },
  { value: 'RW', label: 'Rwanda (+250)' },
]

const RegisterPage: React.FC = () => {
  const navigate = useNavigate()
  const [searchParams] = useSearchParams()
  const { register, isRegistering } = useAuth()

  const [form, setForm] = useState({
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    country: 'NG',
    password: '',
    password_confirmation: '',
    referral_code: searchParams.get('ref') ?? '',
    terms_agreed: false,
  })
  const [error, setError] = useState<string | null>(null)

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    if (form.password.length < 8) {
      setError('Password must be at least 8 characters long.')
      return
    }
    if (form.password !== form.password_confirmation) {
      setError('Passwords do not match.')
      return
    }
    if (!form.terms_agreed) {
      setError('You must agree to the SharpKash Terms of Service and Privacy Policy.')
      return
    }

    try {
      await register(form)
      toast.success('Account Created!', 'Welcome to SharpKash.')
      navigate('/dashboard')
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Registration failed. Please check your details and try again.')
      setError(msg)
      toast.error('Registration Failed', msg)
    }
  }

  return (
    <div className="min-h-screen gradient-bg flex items-center justify-center p-4 py-10">
      <div className="w-full max-w-lg bg-white rounded-2xl shadow-2xl p-8">
        <Link to="/" className="flex items-center justify-center gap-2.5 mb-6">
          <div className="w-10 h-10 rounded-xl bg-brand-primary flex items-center justify-center">
            <ShieldCheck size={22} className="text-brand-accent" />
          </div>
          <span className="text-2xl font-extrabold text-brand-primary">
            Sharp<span className="text-brand-accent">Kash</span>
          </span>
        </Link>

        <div className="text-center mb-6">
          <h1 className="text-2xl font-bold text-brand-primary">Create Your SharpKash Account</h1>
          <p className="text-sm text-slate-500 mt-1">Open multi-currency wallets in under 2 minutes</p>
        </div>

        {error && <Alert variant="error" message={error} className="mb-4" onClose={() => setError(null)} />}

        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <Input
              label="First Name"
              leftIcon={<User size={16} />}
              value={form.first_name}
              onChange={(e) => setForm({ ...form, first_name: e.target.value })}
              placeholder="Amina"
              required
            />
            <Input
              label="Last Name"
              leftIcon={<User size={16} />}
              value={form.last_name}
              onChange={(e) => setForm({ ...form, last_name: e.target.value })}
              placeholder="Okafor"
              required
            />
          </div>

          <Input
            label="Email Address"
            type="email"
            leftIcon={<Mail size={16} />}
            value={form.email}
            onChange={(e) => setForm({ ...form, email: e.target.value })}
            placeholder="amina@example.com"
            required
          />

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <Select
              label="Country"
              value={form.country}
              onChange={(e) => setForm({ ...form, country: e.target.value })}
              options={AFRICAN_COUNTRIES}
            />
            <Input
              label="Phone Number"
              type="tel"
              leftIcon={<Phone size={16} />}
              value={form.phone}
              onChange={(e) => setForm({ ...form, phone: e.target.value })}
              placeholder="+234 803 123 4567"
              required
            />
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <Input
              label="Password"
              type="password"
              leftIcon={<Lock size={16} />}
              showPasswordToggle
              value={form.password}
              onChange={(e) => setForm({ ...form, password: e.target.value })}
              placeholder="Min. 8 characters"
              helperText="Use 8+ chars with uppercase, lowercase & number"
              required
            />
            <Input
              label="Confirm Password"
              type="password"
              leftIcon={<Lock size={16} />}
              showPasswordToggle
              value={form.password_confirmation}
              onChange={(e) => setForm({ ...form, password_confirmation: e.target.value })}
              placeholder="Repeat password"
              required
            />
          </div>

          <Input
            label="Referral Code (Optional)"
            leftIcon={<Gift size={16} />}
            value={form.referral_code}
            onChange={(e) => setForm({ ...form, referral_code: e.target.value })}
            placeholder="e.g. SHARPKASH-2026"
          />

          <label className="flex items-start gap-2.5 text-xs text-slate-600 cursor-pointer pt-1">
            <input
              type="checkbox"
              checked={form.terms_agreed}
              onChange={(e) => setForm({ ...form, terms_agreed: e.target.checked })}
              className="mt-0.5 rounded border-gray-300 text-brand-accent focus:ring-brand-accent"
            />
            <span>
              I agree to the{' '}
              <Link to="/terms" className="font-semibold text-brand-accent hover:underline">
                Terms of Service
              </Link>
              ,{' '}
              <Link to="/privacy" className="font-semibold text-brand-accent hover:underline">
                Privacy Policy
              </Link>
              , and{' '}
              <Link to="/aml-policy" className="font-semibold text-brand-accent hover:underline">
                AML Compliance Policy
              </Link>
              .
            </span>
          </label>

          <Button type="submit" fullWidth size="lg" loading={isRegistering} rightIcon={<ArrowRight size={17} />}>
            Create Free Account
          </Button>
        </form>

        <p className="text-center text-sm text-slate-600 mt-6">
          Already have an account?{' '}
          <Link to="/login" className="font-bold text-brand-accent hover:text-emerald-600">
            Sign In
          </Link>
        </p>
      </div>
    </div>
  )
}

export default RegisterPage
