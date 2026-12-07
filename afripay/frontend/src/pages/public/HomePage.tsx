import React, { useState } from 'react'
import { Link } from 'react-router-dom'
import {
  Wallet,
  Bitcoin,
  Plane,
  Smartphone,
  Receipt,
  Send,
  ShieldCheck,
  Lock,
  Zap,
  Globe,
  Headphones,
  CheckCircle,
  ChevronDown,
  ArrowRight,
  UserPlus,
  CreditCard,
  Sparkles,
} from 'lucide-react'
import Navbar from '../../components/layout/Navbar'
import Footer from '../../components/layout/Footer'
import Button from '../../components/ui/Button'

const services = [
  {
    icon: <Wallet size={24} />,
    title: 'Digital Wallet',
    description: 'Hold, send, and convert NGN, USD, GHS, KES, and ZAR with instant virtual bank accounts.',
    badge: 'Zero Monthly Fee',
  },
  {
    icon: <Bitcoin size={24} />,
    title: 'Crypto Trading',
    description: 'Buy, sell, deposit, and withdraw BTC, ETH, and USDT (TRC20/ERC20/BEP20) at real-time market rates.',
    badge: '0.5% Fee',
  },
  {
    icon: <Plane size={24} />,
    title: 'Flight Booking',
    description: 'Search and book domestic, pan-African, and international flights directly from your SharpKash wallet.',
    badge: 'Instant E-Ticket',
  },
  {
    icon: <Smartphone size={24} />,
    title: 'Airtime & Data',
    description: 'Instant top-ups for MTN, Airtel, Glo, and 9mobile with automatic network detection and 2% cashback.',
    badge: '2% Cashback',
  },
  {
    icon: <Receipt size={24} />,
    title: 'Bill Payment',
    description: 'Pay prepaid/postpaid electricity (IKEDC, EKEDC, AEDC), DStv, GOtv, StarTimes, and broadband bills.',
    badge: 'Instant Token',
  },
  {
    icon: <Send size={24} />,
    title: 'Money Transfer',
    description: 'Send funds locally and across African borders in seconds with transparent FX rates and zero hidden fees.',
    badge: 'Cross-Border',
  },
]

const features = [
  {
    icon: <Zap size={22} />,
    title: 'Sub-Second Settlements',
    desc: 'Double-entry ledger architecture ensures every transfer, bill payment, and crypto trade settles instantaneously.',
  },
  {
    icon: <Globe size={22} />,
    title: 'Pan-African Reach',
    desc: 'Operate seamlessly across Nigeria, Ghana, Kenya, South Africa, Uganda, Tanzania, and Rwanda.',
  },
  {
    icon: <Lock size={22} />,
    title: 'Bank-Grade Encryption',
    desc: '256-bit AES encryption, biometric/2FA protection, and immutable ledger auditing protect every kobo.',
  },
  {
    icon: <Headphones size={22} />,
    title: '24/7 Live Support',
    desc: 'Dedicated African customer success engineers available around the clock via ticket, chat, and phone.',
  },
]

const steps = [
  {
    step: '01',
    icon: <UserPlus size={24} />,
    title: 'Create Your Free Account',
    desc: 'Sign up in under 2 minutes with your email, phone number, and country. Complete Tier 1 KYC instantly.',
  },
  {
    step: '02',
    icon: <CreditCard size={24} />,
    title: 'Fund Your Multi-Currency Wallet',
    desc: 'Deposit via instant bank transfer, debit card, or USDT blockchain deposit with automatic crediting.',
  },
  {
    step: '03',
    icon: <Sparkles size={24} />,
    title: 'Transact Without Borders',
    desc: 'Trade crypto, book global flights, pay utility bills, recharge airtime/data, and transfer worldwide.',
  },
]

const faqs = [
  {
    q: 'What is SharpKash and who can use it?',
    a: 'SharpKash is an all-in-one African fintech super-app offering multi-currency wallets, crypto trading, flight booking, airtime/data top-ups, and bill payments. Residents of Nigeria, Ghana, Kenya, South Africa, Uganda, Tanzania, and Rwanda can register in minutes.',
  },
  {
    q: 'How secure are my funds and personal information?',
    a: 'All funds are safeguarded using strict double-entry ledger accounting, PCI-DSS Level 1 security controls, AES-256 encryption at rest, TLS 1.3 in transit, and optional Two-Factor Authentication (2FA).',
  },
  {
    q: 'How fast are wallet deposits and bank withdrawals?',
    a: 'Bank transfer deposits reflect within seconds via dedicated virtual account numbers. Withdrawals to any supported Nigerian or African bank account settle in under 60 seconds.',
  },
  {
    q: 'Which cryptocurrencies and networks does SharpKash support?',
    a: 'You can buy, sell, hold, and convert Bitcoin (BTC), Ethereum (ETH), and Tether (USDT). USDT deposits and withdrawals support TRC20, ERC20, and BEP20 networks.',
  },
  {
    q: 'What are the KYC verification tiers and limits?',
    a: 'Tier 1 (BVN/NIN) unlocks up to ₦500,000 daily transactions. Tier 2 (Government ID + Selfie) unlocks ₦5,000,000 daily. Tier 3 (Proof of Address) enables unlimited institutional-grade volume.',
  },
  {
    q: 'Can I book international flights using my NGN wallet?',
    a: 'Yes! Search live domestic and international routes from Lagos, Abuja, Accra, Nairobi, and Johannesburg to London, Dubai, New York, and more — and pay directly in NGN or USD.',
  },
  {
    q: 'Do I earn cashback on airtime and data purchases?',
    a: 'Yes, every airtime and data recharge on MTN, Airtel, Glo, and 9mobile automatically rewards you with up to 2% instant cashback directly into your SharpKash wallet.',
  },
  {
    q: 'How do electricity tokens work on SharpKash?',
    a: 'Select your DISCO (IKEDC, EKEDC, AEDC, IBEDC, PHED, KEDCO), validate your meter number, and pay. Your 20-digit prepaid meter token is generated instantly on-screen and sent via email/SMS.',
  },
  {
    q: 'How does the SharpKash Referral Program work?',
    a: 'Share your unique referral link with friends. Once they verify KYC and complete their first qualifying transaction of ₦10,000+, both of you earn instant cash rewards.',
  },
  {
    q: 'How can I contact support if a transaction is delayed?',
    a: 'Open a support ticket directly from your dashboard Support tab, email support@sharpkash.com, or call our 24/7 toll-free desk at +234 800 SHARPKASH.',
  },
]

const HomePage: React.FC = () => {
  const [openFaq, setOpenFaq] = useState<number | null>(0)

  return (
    <div className="min-h-screen flex flex-col bg-brand-light">
      <Navbar />

      {/* Hero Section — Sorrel Botanical Sage Panel on Warm Off-White Canvas */}
      <section className="pt-6 pb-8 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full">
        <div className="relative overflow-hidden rounded-3xl gradient-bg text-[#FAF8F2] shadow-xl">
          <div className="absolute -top-24 -right-24 w-96 h-96 bg-[#FAF8F2]/15 rounded-full blur-3xl" />
          <div className="absolute -bottom-24 -left-24 w-96 h-96 bg-[#1F2D21]/10 rounded-full blur-3xl" />

          <div className="relative px-6 sm:px-10 lg:px-14 py-14 lg:py-20">
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
              <div className="lg:col-span-7 space-y-6 animate-slide-up">
                <div className="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#FAF8F2]/15 border border-[#FAF8F2]/30 text-xs font-semibold text-[#FAF8F2]">
                  <ShieldCheck size={15} />
                  Trusted by 500,000+ Africans across 7 Countries
                </div>

                <h1 className="text-4xl sm:text-5xl lg:text-6xl font-black tracking-tight leading-[1.08] text-[#FAF8F2]">
                  Banking Without{' '}
                  <span className="italic font-semibold text-[#1F2D21]">Borders.</span>
                </h1>

                <p className="text-base sm:text-lg text-[#FAF8F2]/90 max-w-2xl leading-relaxed">
                  Africa&apos;s unified financial super-app. Manage NGN &amp; USD wallets, trade BTC/ETH/USDT,
                  book global flights, pay utility bills, and send money across Africa — all from one
                  ultra-secure dashboard.
                </p>

                <div className="flex flex-wrap items-center gap-4 pt-2">
                  <Link to="/register">
                    <Button
                      size="lg"
                      className="!bg-[#FAF8F2] !text-[#1F2D21] hover:!bg-white shadow-md"
                      rightIcon={<ArrowRight size={18} />}
                    >
                      Create Free Account
                    </Button>
                  </Link>
                  <Link to="/login">
                    <Button
                      size="lg"
                      variant="outline"
                      className="!border-[#FAF8F2]/60 !text-[#FAF8F2] hover:!bg-[#FAF8F2]/15"
                    >
                      Sign In to Dashboard
                    </Button>
                  </Link>
                </div>

                <div className="grid grid-cols-3 gap-6 pt-6 border-t border-[#FAF8F2]/25 max-w-lg">
                  <div>
                    <p className="text-2xl font-extrabold text-[#FAF8F2]">$1.2B+</p>
                    <p className="text-xs text-[#FAF8F2]/80">Processed Volume</p>
                  </div>
                  <div>
                    <p className="text-2xl font-extrabold text-[#FAF8F2]">99.98%</p>
                    <p className="text-xs text-[#FAF8F2]/80">Platform Uptime</p>
                  </div>
                  <div>
                    <p className="text-2xl font-extrabold text-[#FAF8F2]">&lt; 5s</p>
                    <p className="text-xs text-[#FAF8F2]/80">Avg. Settlement</p>
                  </div>
                </div>
              </div>

              {/* Hero Visual Card — Crisp Warm Off-White Floating Panel */}
              <div className="lg:col-span-5">
                <div className="bg-[#FAF8F2] text-[#1F2D21] rounded-2xl p-6 shadow-2xl border border-[#E2DED0] space-y-5">
                  <div className="flex items-center justify-between">
                    <div>
                      <p className="text-xs text-[#5E6C5E] uppercase tracking-wider font-semibold">Total Portfolio</p>
                      <p className="text-3xl font-black mt-1 text-[#1F2D21]">₦4,850,420.00</p>
                    </div>
                    <span className="px-2.5 py-1 rounded-full bg-[#E8EFE4] text-[#34482E] text-xs font-bold">
                      +14.8% ↑
                    </span>
                  </div>

                  <div className="grid grid-cols-2 gap-3">
                    <div className="bg-white border border-[#E2DED0] rounded-xl p-3.5">
                      <p className="text-xs text-[#5E6C5E]">USD Wallet</p>
                      <p className="text-lg font-bold mt-0.5 text-[#1F2D21]">$2,140.50</p>
                    </div>
                    <div className="bg-white border border-[#E2DED0] rounded-xl p-3.5">
                      <p className="text-xs text-[#5E6C5E]">USDT (TRC20)</p>
                      <p className="text-lg font-bold mt-0.5 text-[#1F2D21]">1,250.00 USDT</p>
                    </div>
                  </div>

                  <div className="space-y-2.5 pt-2 border-t border-[#E2DED0] text-xs">
                    <div className="flex items-center justify-between bg-white border border-[#E2DED0]/80 rounded-lg px-3 py-2.5">
                      <span className="font-medium text-[#1F2D21]">Flight LOS → LHR Confirmed</span>
                      <span className="font-bold text-[#48603F]">Issued</span>
                    </div>
                    <div className="flex items-center justify-between bg-white border border-[#E2DED0]/80 rounded-lg px-3 py-2.5">
                      <span className="font-medium text-[#1F2D21]">BTC Purchase (0.015 BTC)</span>
                      <span className="font-bold text-[#48603F]">Settled</span>
                    </div>
                    <div className="flex items-center justify-between bg-white border border-[#E2DED0]/80 rounded-lg px-3 py-2.5">
                      <span className="font-medium text-[#1F2D21]">IKEDC Prepaid Token</span>
                      <span className="font-bold text-[#48603F]">Delivered</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* Services Grid */}
      <section id="services" className="py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="text-center max-w-2xl mx-auto mb-14">
          <span className="text-xs font-bold uppercase tracking-widest text-brand-accent">
            All-In-One Ecosystem
          </span>
          <h2 className="text-3xl sm:text-4xl font-extrabold text-brand-primary mt-2">
            Every Financial Service You Need, Unified
          </h2>
          <p className="text-slate-600 mt-3">
            Stop juggling six different apps. SharpKash combines digital banking, crypto liquidity, travel, and daily utilities.
          </p>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {services.map((s) => (
            <div
              key={s.title}
              className="bg-white rounded-xl shadow-lg p-6 border border-slate-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-200 flex flex-col justify-between"
            >
              <div>
                <div className="flex items-center justify-between mb-4">
                  <div className="w-12 h-12 rounded-xl bg-brand-primary text-brand-accent flex items-center justify-center">
                    {s.icon}
                  </div>
                  <span className="text-xs font-semibold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700">
                    {s.badge}
                  </span>
                </div>
                <h3 className="text-lg font-bold text-brand-primary">{s.title}</h3>
                <p className="text-sm text-slate-600 mt-2 leading-relaxed">{s.description}</p>
              </div>
              <Link
                to="/register"
                className="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-accent hover:text-emerald-600"
              >
                Explore {s.title} <ArrowRight size={15} />
              </Link>
            </div>
          ))}
        </div>
      </section>

      {/* Features Section */}
      <section className="py-20 bg-white border-y border-slate-100">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center max-w-2xl mx-auto mb-14">
            <span className="text-xs font-bold uppercase tracking-widest text-brand-accent">
              Why SharpKash
            </span>
            <h2 className="text-3xl sm:text-4xl font-extrabold text-brand-primary mt-2">
              Engineered for Speed, Scale &amp; Reliability
            </h2>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            {features.map((f) => (
              <div key={f.title} className="p-6 rounded-xl bg-brand-light border border-slate-100">
                <div className="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center mb-4">
                  {f.icon}
                </div>
                <h3 className="font-bold text-brand-primary">{f.title}</h3>
                <p className="text-sm text-slate-600 mt-2 leading-relaxed">{f.desc}</p>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* How It Works */}
      <section className="py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="text-center max-w-2xl mx-auto mb-14">
          <span className="text-xs font-bold uppercase tracking-widest text-brand-accent">
            Simple Onboarding
          </span>
          <h2 className="text-3xl sm:text-4xl font-extrabold text-brand-primary mt-2">
            Start Banking Without Borders in 3 Steps
          </h2>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
          {steps.map((item) => (
            <div key={item.step} className="bg-white rounded-xl shadow-lg p-7 relative">
              <span className="text-5xl font-black text-slate-100 absolute top-4 right-5">
                {item.step}
              </span>
              <div className="w-12 h-12 rounded-xl bg-brand-accent text-white flex items-center justify-center mb-5 shadow-md">
                {item.icon}
              </div>
              <h3 className="text-lg font-bold text-brand-primary">{item.title}</h3>
              <p className="text-sm text-slate-600 mt-2 leading-relaxed">{item.desc}</p>
            </div>
          ))}
        </div>
      </section>

      {/* Security Trust Section */}
      <section className="py-20 gradient-bg text-[#FAF8F2]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
            <div>
              <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#FAF8F2]/15 border border-[#FAF8F2]/25 text-[#FAF8F2] text-xs font-semibold mb-4">
                <ShieldCheck size={15} />
                Enterprise Security &amp; Compliance
              </div>
              <h2 className="text-3xl sm:text-4xl font-extrabold leading-tight">
                Protected by Institutional-Grade Financial Safeguards
              </h2>
              <p className="text-[#FAF8F2]/90 mt-4 leading-relaxed">
                Every transaction on SharpKash is recorded in an immutable double-entry ledger, monitored in
                real time by automated AML/fraud screening, and protected with multi-layer encryption.
              </p>
              <div className="mt-6 space-y-3">
                {[
                  'PCI-DSS Level 1 & ISO 27001 Certified Infrastructure',
                  'Real-time BVN, NIN, and Global AML Sanctions Screening',
                  'Immutable Double-Entry Ledger with Daily Reconciliation',
                  'Hardware-backed 2FA & Biometric Session Protection',
                ].map((point) => (
                  <div key={point} className="flex items-center gap-3 text-sm text-[#FAF8F2]">
                    <CheckCircle size={18} className="text-[#1F2D21] flex-shrink-0" />
                    <span>{point}</span>
                  </div>
                ))}
              </div>
            </div>

            <div className="grid grid-cols-2 gap-4">
              {[
                { title: '256-Bit AES', sub: 'End-to-End Encryption' },
                { title: 'NDIC Insured', sub: 'Partner Settlement Banks' },
                { title: '24/7 SOC', sub: 'Active Fraud Monitoring' },
                { title: '100% Reserve', sub: 'Fully Backed User Balances' },
              ].map((badge) => (
                <div key={badge.title} className="bg-[#FAF8F2] text-[#1F2D21] rounded-2xl p-6 text-center shadow-lg">
                  <ShieldCheck size={32} className="text-[#5E7A53] mx-auto mb-3" />
                  <p className="text-lg font-extrabold">{badge.title}</p>
                  <p className="text-xs text-[#5E6C5E] mt-1">{badge.sub}</p>
                </div>
              ))}
            </div>
          </div>
        </div>
      </section>

      {/* FAQ Accordion */}
      <section className="py-20 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
        <div className="text-center mb-12">
          <span className="text-xs font-bold uppercase tracking-widest text-brand-accent">
            Frequently Asked Questions
          </span>
          <h2 className="text-3xl sm:text-4xl font-extrabold text-brand-primary mt-2">
            Everything You Need to Know
          </h2>
        </div>

        <div className="space-y-3">
          {faqs.map((faq, idx) => {
            const isOpen = openFaq === idx
            return (
              <div
                key={faq.q}
                className="bg-white rounded-xl shadow-md border border-slate-100 overflow-hidden"
              >
                <button
                  type="button"
                  onClick={() => setOpenFaq(isOpen ? null : idx)}
                  className="w-full px-6 py-4 text-left flex items-center justify-between gap-4 hover:bg-slate-50 transition-colors"
                >
                  <span className="font-semibold text-brand-primary text-sm sm:text-base">
                    {faq.q}
                  </span>
                  <ChevronDown
                    size={18}
                    className={`text-brand-accent flex-shrink-0 transition-transform duration-200 ${
                      isOpen ? 'rotate-180' : ''
                    }`}
                  />
                </button>
                {isOpen && (
                  <div className="px-6 pb-5 text-sm text-slate-600 leading-relaxed border-t border-slate-50 pt-3">
                    {faq.a}
                  </div>
                )}
              </div>
            )
          })}
        </div>
      </section>

      <Footer />
    </div>
  )
}

export default HomePage
