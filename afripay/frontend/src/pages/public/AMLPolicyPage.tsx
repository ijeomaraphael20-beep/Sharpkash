import React from 'react'
import { ShieldCheck } from 'lucide-react'
import Navbar from '../../components/layout/Navbar'
import Footer from '../../components/layout/Footer'

const AMLPolicyPage: React.FC = () => (
  <div className="min-h-screen flex flex-col bg-brand-light">
    <Navbar />
    <section className="gradient-bg text-white py-14">
      <div className="max-w-4xl mx-auto px-4">
        <div className="inline-flex items-center gap-2 text-emerald-300 text-xs font-semibold mb-2">
          <ShieldCheck size={16} /> Regulatory Compliance
        </div>
        <h1 className="text-3xl sm:text-4xl font-black">Anti-Money Laundering (AML) &amp; CFT Policy</h1>
        <p className="text-slate-300 text-sm mt-2">Zero-tolerance framework against financial crime</p>
      </div>
    </section>
    <main className="flex-1 max-w-4xl mx-auto px-4 sm:px-6 py-12 w-full">
      <div className="bg-white rounded-2xl shadow-lg p-8 space-y-6 text-sm text-slate-700 leading-relaxed">
        <section>
          <h2 className="text-lg font-bold text-brand-primary mb-2">1. Customer Due Diligence (CDD &amp; KYC)</h2>
          <p>SharpKash enforces tiered Know Your Customer (KYC) verification across Tier 1 (BVN/NIN), Tier 2 (Government ID + Liveness Selfie), and Tier 3 (Verified Proof of Address &amp; Source of Funds).</p>
        </section>
        <section>
          <h2 className="text-lg font-bold text-brand-primary mb-2">2. Transaction Monitoring &amp; Risk Scoring</h2>
          <p>Automated compliance engines continuously screen fiat transfers and blockchain deposits/withdrawals for structuring, velocity anomalies, high-risk jurisdictions, and sanctioned wallet addresses.</p>
        </section>
        <section>
          <h2 className="text-lg font-bold text-brand-primary mb-2">3. Suspicious Activity Reporting (STR)</h2>
          <p>Where prohibited activity is suspected, SharpKash&apos;s Compliance Officer files mandatory Suspicious Transaction Reports with relevant Financial Intelligence Units (NFIU, FIC, FRC) in full compliance with local and FATF standards.</p>
        </section>
      </div>
    </main>
    <Footer />
  </div>
)

export default AMLPolicyPage
