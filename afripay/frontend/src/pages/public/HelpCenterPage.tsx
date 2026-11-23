import React, { useState } from 'react'
import { Link } from 'react-router-dom'
import { Search, Wallet, Bitcoin, Plane, ShieldCheck, Smartphone, Receipt, ArrowRight } from 'lucide-react'
import Navbar from '../../components/layout/Navbar'
import Footer from '../../components/layout/Footer'
import Button from '../../components/ui/Button'

const categories = [
  { icon: <Wallet size={22} />, title: 'Wallets & Transfers', count: 14, desc: 'Funding NGN/USD wallets, bank withdrawals, FX swaps, and statements.' },
  { icon: <Bitcoin size={22} />, title: 'Crypto & USDT', count: 12, desc: 'Buying/selling BTC & ETH, TRC20/ERC20/BEP20 deposit confirmations.' },
  { icon: <Plane size={22} />, title: 'Flight Bookings', count: 9, desc: 'Passenger details, e-ticket delivery, rescheduling, and cancellations.' },
  { icon: <Smartphone size={22} />, title: 'Airtime & Data', count: 8, desc: 'MTN, Airtel, Glo, 9mobile instant delivery and 2% cashback rules.' },
  { icon: <Receipt size={22} />, title: 'Utility Bills', count: 10, desc: 'Prepaid electricity tokens, DStv/GOtv/StarTimes bouquets & broadband.' },
  { icon: <ShieldCheck size={22} />, title: 'Account & KYC', count: 11, desc: 'BVN/NIN verification, Tier 1–3 limits, 2FA, and fraud protection.' },
]

const HelpCenterPage: React.FC = () => {
  const [query, setQuery] = useState('')
  const filtered = categories.filter(
    (c) =>
      c.title.toLowerCase().includes(query.toLowerCase()) ||
      c.desc.toLowerCase().includes(query.toLowerCase())
  )

  return (
    <div className="min-h-screen flex flex-col bg-brand-light">
      <Navbar />
      <section className="gradient-bg text-white py-16">
        <div className="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
          <h1 className="text-4xl font-black">How can we help you?</h1>
          <p className="text-slate-300 mt-2">Search guides, tutorials, and troubleshooting articles</p>
          <div className="mt-6 relative max-w-xl mx-auto">
            <Search size={18} className="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" />
            <input
              type="text"
              value={query}
              onChange={(e) => setQuery(e.target.value)}
              placeholder="Search e.g. USDT deposit, flight refund, electricity token..."
              className="w-full pl-11 pr-4 py-3.5 rounded-xl text-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-accent shadow-xl"
            />
          </div>
        </div>
      </section>

      <main className="flex-1 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-14 w-full space-y-12">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {filtered.map((cat) => (
            <Link
              key={cat.title}
              to="/faq"
              className="bg-white rounded-xl shadow-lg p-6 border border-slate-100 hover:border-brand-accent/40 hover:-translate-y-0.5 transition-all"
            >
              <div className="flex items-center justify-between mb-4">
                <div className="w-11 h-11 rounded-xl bg-brand-primary text-brand-accent flex items-center justify-center">
                  {cat.icon}
                </div>
                <span className="text-xs font-semibold text-slate-500">{cat.count} articles</span>
              </div>
              <h3 className="font-bold text-brand-primary">{cat.title}</h3>
              <p className="text-sm text-slate-600 mt-1.5">{cat.desc}</p>
            </Link>
          ))}
        </div>

        <div className="bg-brand-primary text-white rounded-2xl p-8 flex flex-col sm:flex-row items-center justify-between gap-6">
          <div>
            <h2 className="text-xl font-bold">Still need assistance?</h2>
            <p className="text-sm text-slate-300 mt-1">
              Open a live ticket or speak directly with our 24/7 support specialists.
            </p>
          </div>
          <Link to="/contact">
            <Button rightIcon={<ArrowRight size={16} />}>Contact Support</Button>
          </Link>
        </div>
      </main>
      <Footer />
    </div>
  )
}

export default HelpCenterPage
