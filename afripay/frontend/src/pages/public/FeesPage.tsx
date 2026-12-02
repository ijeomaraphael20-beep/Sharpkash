import React from 'react'
import { Link } from 'react-router-dom'
import Navbar from '../../components/layout/Navbar'
import Footer from '../../components/layout/Footer'
import Button from '../../components/ui/Button'
import Badge from '../../components/ui/Badge'

const feeSchedule = [
  { service: 'Wallet Account Opening & Maintenance', fee: 'Free', notes: 'NGN, USD, USDT, BTC, ETH' },
  { service: 'SharpKash-to-SharpKash Instant Transfer', fee: 'Free', notes: 'Zero fees across all users' },
  { service: 'Bank Transfer Deposit (Virtual Account)', fee: '₦50 flat', notes: 'Capped at ₦50 regardless of amount' },
  { service: 'Bank Withdrawal (NGN)', fee: '₦50 flat', notes: 'Settles in under 60 seconds' },
  { service: 'Crypto Buy / Sell (BTC, ETH, USDT)', fee: '0.50%', notes: 'Live institutional liquidity spread' },
  { service: 'USDT Withdrawal (TRC20 / BEP20 / ERC20)', fee: '1.0 / 0.8 / 8.5 USDT', notes: 'Standard blockchain network fee' },
  { service: 'Airtime & Data Top-ups', fee: 'Free (2% Cashback)', notes: 'MTN, Airtel, Glo, 9mobile' },
  { service: 'Electricity & Cable TV Bills', fee: '₦100 flat', notes: 'Instant meter token & bouquet activation' },
  { service: 'Flight Bookings', fee: '0% SharpKash Markup', notes: 'Direct airline fare + statutory taxes' },
]

const FeesPage: React.FC = () => (
  <div className="min-h-screen flex flex-col bg-brand-light">
    <Navbar />
    <section className="gradient-bg text-white py-16">
      <div className="max-w-5xl mx-auto px-4 text-center">
        <Badge variant="success">Transparent Pricing</Badge>
        <h1 className="text-4xl font-black mt-3">Simple, Honest Fees</h1>
        <p className="text-slate-300 mt-2 max-w-xl mx-auto">
          No hidden charges, no surprise FX spreads. See every fee upfront before you transact.
        </p>
      </div>
    </section>

    <main className="flex-1 max-w-5xl mx-auto px-4 sm:px-6 py-14 w-full">
      <div className="bg-white rounded-2xl shadow-lg overflow-hidden">
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="bg-brand-primary text-white text-left">
                <th className="px-6 py-4 font-semibold">Service</th>
                <th className="px-6 py-4 font-semibold">Fee</th>
                <th className="px-6 py-4 font-semibold">Details</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {feeSchedule.map((row) => (
                <tr key={row.service} className="hover:bg-slate-50">
                  <td className="px-6 py-4 font-semibold text-brand-primary">{row.service}</td>
                  <td className="px-6 py-4 font-bold text-emerald-600">{row.fee}</td>
                  <td className="px-6 py-4 text-slate-600">{row.notes}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>

      <div className="text-center mt-10">
        <Link to="/register">
          <Button size="lg">Open Your Free SharpKash Account</Button>
        </Link>
      </div>
    </main>
    <Footer />
  </div>
)

export default FeesPage
