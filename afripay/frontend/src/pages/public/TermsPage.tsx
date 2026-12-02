import React from 'react'
import Navbar from '../../components/layout/Navbar'
import Footer from '../../components/layout/Footer'

const TermsPage: React.FC = () => (
  <div className="min-h-screen flex flex-col bg-brand-light">
    <Navbar />
    <section className="gradient-bg text-white py-14">
      <div className="max-w-4xl mx-auto px-4">
        <h1 className="text-3xl sm:text-4xl font-black">Terms of Service</h1>
        <p className="text-slate-300 text-sm mt-2">Last Updated: January 2026</p>
      </div>
    </section>
    <main className="flex-1 max-w-4xl mx-auto px-4 sm:px-6 py-12 w-full">
      <div className="bg-white rounded-2xl shadow-lg p-8 space-y-6 text-sm text-slate-700 leading-relaxed">
        <section>
          <h2 className="text-lg font-bold text-brand-primary mb-2">1. Acceptance of Terms</h2>
          <p>By registering for an SharpKash account or accessing any SharpKash mobile, web, or API service, you agree to be bound by these Terms of Service and all applicable financial regulations in your jurisdiction.</p>
        </section>
        <section>
          <h2 className="text-lg font-bold text-brand-primary mb-2">2. Account Eligibility &amp; KYC Verification</h2>
          <p>You must be at least 18 years old and provide accurate, verifiable identity information. SharpKash reserves the right to restrict, freeze, or close accounts that fail KYC/AML verification checks.</p>
        </section>
        <section>
          <h2 className="text-lg font-bold text-brand-primary mb-2">3. Wallets, Transfers &amp; Double-Entry Settlement</h2>
          <p>All wallet transactions are processed via SharpKash&apos;s immutable ledger. Completed bank transfers, bill payments, airtime recharges, and blockchain withdrawals are final and cannot be unilaterally reversed once settled externally.</p>
        </section>
        <section>
          <h2 className="text-lg font-bold text-brand-primary mb-2">4. Digital Asset (Crypto) Risk Disclosure</h2>
          <p>Cryptocurrency prices are volatile. You acknowledge sole responsibility for evaluating market risks when buying, selling, depositing, or withdrawing BTC, ETH, or USDT on SharpKash.</p>
        </section>
        <section>
          <h2 className="text-lg font-bold text-brand-primary mb-2">5. Flight Bookings &amp; Third-Party Providers</h2>
          <p>Airline tickets issued through SharpKash are governed by the respective airline&apos;s fare rules, baggage policies, and refund terms.</p>
        </section>
      </div>
    </main>
    <Footer />
  </div>
)

export default TermsPage
