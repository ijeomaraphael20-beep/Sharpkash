import React from 'react'
import { Link } from 'react-router-dom'
import { Globe, ShieldCheck, Users, Award, ArrowRight } from 'lucide-react'
import Navbar from '../../components/layout/Navbar'
import Footer from '../../components/layout/Footer'
import Button from '../../components/ui/Button'

const AboutPage: React.FC = () => {
  return (
    <div className="min-h-screen flex flex-col bg-brand-light">
      <Navbar />

      <section className="gradient-bg text-white py-20">
        <div className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
          <span className="text-xs font-bold uppercase tracking-widest text-brand-accent">
            Our Mission
          </span>
          <h1 className="text-4xl sm:text-5xl font-black mt-3">
            Building Africa&apos;s Borderless Financial Backbone
          </h1>
          <p className="text-slate-300 mt-4 max-w-2xl mx-auto text-lg leading-relaxed">
            SharpKash empowers individuals and businesses across Africa to move money, invest in digital assets,
            book global travel, and pay everyday bills without friction.
          </p>
        </div>
      </section>

      <main className="flex-1 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-16 space-y-16">
        <div className="grid grid-cols-1 md:grid-cols-4 gap-6">
          {[
            { icon: <Users size={22} />, value: '500K+', label: 'Active Customers' },
            { icon: <Globe size={22} />, value: '7 Countries', label: 'Pan-African Presence' },
            { icon: <ShieldCheck size={22} />, value: '$1.2B+', label: 'Annualized Volume' },
            { icon: <Award size={22} />, value: '99.98%', label: 'Ledger Accuracy & Uptime' },
          ].map((stat) => (
            <div key={stat.label} className="bg-white rounded-xl shadow-lg p-6 text-center">
              <div className="w-11 h-11 rounded-xl bg-emerald-50 text-brand-accent flex items-center justify-center mx-auto mb-3">
                {stat.icon}
              </div>
              <p className="text-2xl font-extrabold text-brand-primary">{stat.value}</p>
              <p className="text-xs text-slate-500 mt-1">{stat.label}</p>
            </div>
          ))}
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-2 gap-10 items-center bg-white rounded-2xl shadow-lg p-8 lg:p-12">
          <div>
            <h2 className="text-2xl font-bold text-brand-primary">Why We Started SharpKash</h2>
            <p className="text-slate-600 mt-4 leading-relaxed">
              Cross-border commerce and digital financial access in Africa have long been fragmented by high FX
              spreads, unreliable payment rails, and disconnected utility apps.
            </p>
            <p className="text-slate-600 mt-3 leading-relaxed">
              Founded in Lagos with engineering hubs in Nairobi, Accra, and Cape Town, SharpKash unifies banking-grade
              double-entry accounting, multi-currency liquidity, compliant crypto settlement, and lifestyle payments
              under one intuitive platform.
            </p>
            <div className="mt-6">
              <Link to="/register">
                <Button rightIcon={<ArrowRight size={16} />}>Join SharpKash Today</Button>
              </Link>
            </div>
          </div>

          <div className="space-y-4">
            {[
              { title: 'Transparency First', desc: 'Zero hidden spreads. Every fee and FX rate is shown upfront before you confirm.' },
              { title: 'Compliance by Design', desc: 'Built in partnership with regulated settlement banks and global AML screening networks.' },
              { title: 'Customer Obsession', desc: '24/7 responsive support backed by real-time automated reconciliation.' },
            ].map((val) => (
              <div key={val.title} className="p-5 rounded-xl bg-brand-light border border-slate-100">
                <h3 className="font-bold text-brand-primary">{val.title}</h3>
                <p className="text-sm text-slate-600 mt-1">{val.desc}</p>
              </div>
            ))}
          </div>
        </div>
      </main>

      <Footer />
    </div>
  )
}

export default AboutPage
