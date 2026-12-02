import React from 'react'
import Navbar from '../../components/layout/Navbar'
import Footer from '../../components/layout/Footer'

const PrivacyPage: React.FC = () => (
  <div className="min-h-screen flex flex-col bg-brand-light">
    <Navbar />
    <section className="gradient-bg text-white py-14">
      <div className="max-w-4xl mx-auto px-4">
        <h1 className="text-3xl sm:text-4xl font-black">Privacy Policy</h1>
        <p className="text-slate-300 text-sm mt-2">NDPR &amp; GDPR Compliant Data Protection Notice</p>
      </div>
    </section>
    <main className="flex-1 max-w-4xl mx-auto px-4 sm:px-6 py-12 w-full">
      <div className="bg-white rounded-2xl shadow-lg p-8 space-y-6 text-sm text-slate-700 leading-relaxed">
        <section>
          <h2 className="text-lg font-bold text-brand-primary mb-2">1. Information We Collect</h2>
          <p>We collect identity data (name, DOB, BVN/NIN, government ID), contact information, financial transaction records, and device security telemetry solely to deliver regulated financial services and prevent fraud.</p>
        </section>
        <section>
          <h2 className="text-lg font-bold text-brand-primary mb-2">2. How We Protect Your Data</h2>
          <p>Sensitive KYC documents, BVN/NIN records, and bank account numbers are encrypted using AES-256 encryption at rest and transmitted exclusively over TLS 1.3 channels with strict role-based access controls.</p>
        </section>
        <section>
          <h2 className="text-lg font-bold text-brand-primary mb-2">3. Data Sharing</h2>
          <p>We never sell your personal data. We share data strictly with licensed settlement banks, identity verification partners, airline GDS providers, and regulatory authorities as mandated by law.</p>
        </section>
        <section>
          <h2 className="text-lg font-bold text-brand-primary mb-2">4. Your Privacy Rights</h2>
          <p>You may request access to, correction of, or export of your personal data at any time by contacting privacy@sharpkash.com, subject to statutory financial record retention periods (minimum 5 years).</p>
        </section>
      </div>
    </main>
    <Footer />
  </div>
)

export default PrivacyPage
