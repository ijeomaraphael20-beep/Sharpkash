import React from 'react'
import { Link } from 'react-router-dom'
import { ShieldCheck, Globe, Mail, Phone, MapPin } from 'lucide-react'
import { toast } from '../../hooks/useToast'

const Footer: React.FC = () => {
  const handleSocial = (network: string) => {
    toast.info('Social Link', `Follow SharpKash on ${network} @afripayhq`)
  }

  return (
    <footer className="bg-brand-primary text-slate-300 border-t border-white/10">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10">
          {/* Brand */}
          <div className="lg:col-span-2">
            <Link to="/" className="flex items-center gap-2.5 mb-4">
              <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-brand-accent to-emerald-400 flex items-center justify-center">
                <ShieldCheck size={20} className="text-brand-primary" strokeWidth={2.5} />
              </div>
              <span className="text-xl font-extrabold text-white">
                Sharp<span className="text-brand-accent">Kash</span>
              </span>
            </Link>
            <p className="text-sm text-slate-400 leading-relaxed max-w-sm">
              Africa&apos;s unified digital finance super-app. Multi-currency wallets, instant crypto trading,
              global flight bookings, airtime, data, and utility payments — built with bank-grade security.
            </p>
            <div className="mt-5 space-y-2 text-xs text-slate-400">
              <p className="flex items-center gap-2">
                <MapPin size={14} className="text-brand-accent" />
                14 Victoria Island Financial District, Lagos, Nigeria
              </p>
              <p className="flex items-center gap-2">
                <Mail size={14} className="text-brand-accent" />
                support@sharpkash.com
              </p>
              <p className="flex items-center gap-2">
                <Phone size={14} className="text-brand-accent" />
                +234 800 SHARPKASH (237-4729)
              </p>
            </div>
          </div>

          {/* Products */}
          <div>
            <h4 className="text-white font-semibold text-sm mb-4">Products</h4>
            <ul className="space-y-2.5 text-sm">
              <li><Link to="/dashboard/wallets" className="hover:text-brand-accent transition-colors">Multi-Currency Wallets</Link></li>
              <li><Link to="/dashboard/crypto" className="hover:text-brand-accent transition-colors">Crypto Trading</Link></li>
              <li><Link to="/dashboard/flights" className="hover:text-brand-accent transition-colors">Flight Booking</Link></li>
              <li><Link to="/dashboard/airtime" className="hover:text-brand-accent transition-colors">Airtime &amp; Data</Link></li>
              <li><Link to="/dashboard/bills" className="hover:text-brand-accent transition-colors">Bill Payments</Link></li>
            </ul>
          </div>

          {/* Company */}
          <div>
            <h4 className="text-white font-semibold text-sm mb-4">Company</h4>
            <ul className="space-y-2.5 text-sm">
              <li><Link to="/about" className="hover:text-brand-accent transition-colors">About SharpKash</Link></li>
              <li><Link to="/fees" className="hover:text-brand-accent transition-colors">Pricing &amp; Fees</Link></li>
              <li><Link to="/help" className="hover:text-brand-accent transition-colors">Help Center</Link></li>
              <li><Link to="/faq" className="hover:text-brand-accent transition-colors">FAQ</Link></li>
              <li><Link to="/contact" className="hover:text-brand-accent transition-colors">Contact Us</Link></li>
            </ul>
          </div>

          {/* Legal */}
          <div>
            <h4 className="text-white font-semibold text-sm mb-4">Legal &amp; Trust</h4>
            <ul className="space-y-2.5 text-sm">
              <li><Link to="/terms" className="hover:text-brand-accent transition-colors">Terms of Service</Link></li>
              <li><Link to="/privacy" className="hover:text-brand-accent transition-colors">Privacy Policy</Link></li>
              <li><Link to="/aml-policy" className="hover:text-brand-accent transition-colors">AML / KYC Policy</Link></li>
            </ul>
            <div className="mt-5 flex items-center gap-2">
              {['X', 'LinkedIn', 'Instagram'].map((net) => (
                <button
                  key={net}
                  type="button"
                  onClick={() => handleSocial(net)}
                  className="px-2.5 py-1.5 rounded-lg bg-white/5 hover:bg-brand-accent hover:text-brand-primary text-xs font-medium transition-colors"
                >
                  {net}
                </button>
              ))}
            </div>
          </div>
        </div>

        <div className="mt-12 pt-6 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
          <p>&copy; {new Date().getFullYear()} SharpKash Financial Technologies Ltd. All rights reserved.</p>
          <div className="flex items-center gap-2">
            <Globe size={14} className="text-brand-accent" />
            <span>Licensed &amp; Regulated across 7+ African Markets • PCI-DSS Level 1</span>
          </div>
        </div>
      </div>
    </footer>
  )
}

export default Footer
