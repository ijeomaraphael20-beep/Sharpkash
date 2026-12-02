import React, { useState } from 'react'
import { ChevronDown } from 'lucide-react'
import Navbar from '../../components/layout/Navbar'
import Footer from '../../components/layout/Footer'

const faqItems = [
  { category: 'Wallets', q: 'How do I fund my NGN or USD wallet?', a: 'Go to Wallets → Fund Wallet. You can fund via dedicated virtual bank account transfer, debit card, or currency swap from another SharpKash wallet.' },
  { category: 'Wallets', q: 'Are there monthly account maintenance fees?', a: 'No. SharpKash personal wallets carry zero monthly maintenance charges.' },
  { category: 'Crypto', q: 'How long do USDT deposits take to confirm?', a: 'TRC20 deposits confirm in ~2 minutes (20 confirmations), BEP20 in ~1 minute, and ERC20 in ~3–5 minutes.' },
  { category: 'Crypto', q: 'Can I convert Bitcoin directly to Naira?', a: 'Yes. Use the Sell Crypto tab to convert BTC, ETH, or USDT directly into your NGN wallet at live institutional rates.' },
  { category: 'Flights', q: 'How do I receive my flight ticket after booking?', a: 'Immediately upon payment confirmation, your airline PNR and PDF e-ticket appear under Flights → My Bookings and are emailed to you.' },
  { category: 'Bills', q: 'What if my electricity token does not appear immediately?', a: 'Tokens are stored permanently in your Transactions receipt view and also resent via SMS/email. If a DISCO times out, SharpKash auto-reverses funds within 5 minutes.' },
  { category: 'Security', q: 'How do I upgrade from KYC Tier 1 to Tier 2?', a: 'Visit Settings → KYC Verification and upload a valid International Passport, NIN Slip, or Driver’s License alongside a clear selfie.' },
  { category: 'Referrals', q: 'When are referral bonuses paid out?', a: 'Bonuses are credited automatically once your invited friend completes Tier 1 KYC and executes their first qualifying transaction of ₦10,000+.' },
]

const FAQPage: React.FC = () => {
  const [openIndex, setOpenIndex] = useState<number | null>(0)
  const [filter, setFilter] = useState('All')
  const categories = ['All', 'Wallets', 'Crypto', 'Flights', 'Bills', 'Security', 'Referrals']
  const visible = filter === 'All' ? faqItems : faqItems.filter((f) => f.category === filter)

  return (
    <div className="min-h-screen flex flex-col bg-brand-light">
      <Navbar />
      <section className="gradient-bg text-white py-16">
        <div className="max-w-4xl mx-auto px-4 text-center">
          <h1 className="text-4xl font-black">Frequently Asked Questions</h1>
          <p className="text-slate-300 mt-2">Clear answers to common questions about SharpKash</p>
        </div>
      </section>

      <main className="flex-1 max-w-4xl mx-auto px-4 sm:px-6 py-12 w-full">
        <div className="flex flex-wrap gap-2 justify-center mb-8">
          {categories.map((cat) => (
            <button
              key={cat}
              type="button"
              onClick={() => setFilter(cat)}
              className={`px-4 py-2 rounded-full text-xs font-semibold transition-all ${
                filter === cat
                  ? 'bg-brand-primary text-white shadow'
                  : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200'
              }`}
            >
              {cat}
            </button>
          ))}
        </div>

        <div className="space-y-3">
          {visible.map((item, idx) => {
            const isOpen = openIndex === idx
            return (
              <div key={item.q} className="bg-white rounded-xl shadow-md border border-slate-100 overflow-hidden">
                <button
                  type="button"
                  onClick={() => setOpenIndex(isOpen ? null : idx)}
                  className="w-full px-6 py-4 text-left flex items-center justify-between gap-4 hover:bg-slate-50"
                >
                  <div>
                    <span className="text-[11px] font-bold uppercase text-brand-accent">{item.category}</span>
                    <p className="font-semibold text-brand-primary mt-0.5">{item.q}</p>
                  </div>
                  <ChevronDown size={18} className={`text-brand-accent transition-transform ${isOpen ? 'rotate-180' : ''}`} />
                </button>
                {isOpen && (
                  <div className="px-6 pb-5 pt-2 text-sm text-slate-600 border-t border-slate-50 leading-relaxed">
                    {item.a}
                  </div>
                )}
              </div>
            )
          })}
        </div>
      </main>
      <Footer />
    </div>
  )
}

export default FAQPage
