import React, { useState } from 'react'
import { Mail, Phone, MapPin, Send, Clock } from 'lucide-react'
import Navbar from '../../components/layout/Navbar'
import Footer from '../../components/layout/Footer'
import Input from '../../components/ui/Input'
import Select from '../../components/ui/Select'
import Button from '../../components/ui/Button'
import { toast } from '../../hooks/useToast'

const ContactPage: React.FC = () => {
  const [form, setForm] = useState({ name: '', email: '', topic: 'general', message: '' })
  const [sending, setSending] = useState(false)

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault()
    setSending(true)
    setTimeout(() => {
      setSending(false)
      toast.success('Message Sent!', 'Our team will respond to your inquiry within 2 hours.')
      setForm({ name: '', email: '', topic: 'general', message: '' })
    }, 600)
  }

  return (
    <div className="min-h-screen flex flex-col bg-brand-light">
      <Navbar />
      <section className="gradient-bg text-white py-16">
        <div className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
          <h1 className="text-4xl font-black">Contact SharpKash</h1>
          <p className="text-slate-300 mt-3 max-w-xl mx-auto">
            Have a question about wallets, enterprise APIs, or compliance? Our support team is here 24/7.
          </p>
        </div>
      </section>

      <main className="flex-1 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-14 w-full">
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-8">
          <div className="lg:col-span-5 space-y-5">
            {[
              { icon: <Mail size={20} />, title: 'Email Support', value: 'support@sharpkash.com', sub: 'Avg. reply time under 2 hours' },
              { icon: <Phone size={20} />, title: '24/7 Toll-Free Hotline', value: '+234 800 SHARPKASH', sub: 'Nigeria, Ghana, Kenya & SA lines' },
              { icon: <MapPin size={20} />, title: 'Headquarters', value: '14 Victoria Island, Lagos', sub: 'Regional offices in Accra & Nairobi' },
              { icon: <Clock size={20} />, title: 'Operations Hours', value: '24/7/365 Live Desk', sub: 'Instant dispute & fraud desk' },
            ].map((item) => (
              <div key={item.title} className="bg-white rounded-xl shadow-lg p-5 flex items-start gap-4">
                <div className="w-11 h-11 rounded-xl bg-emerald-50 text-brand-accent flex items-center justify-center flex-shrink-0">
                  {item.icon}
                </div>
                <div>
                  <h3 className="font-bold text-brand-primary text-sm">{item.title}</h3>
                  <p className="font-semibold text-brand-secondary mt-0.5">{item.value}</p>
                  <p className="text-xs text-slate-500 mt-0.5">{item.sub}</p>
                </div>
              </div>
            ))}
          </div>

          <div className="lg:col-span-7 bg-white rounded-2xl shadow-lg p-8">
            <h2 className="text-xl font-bold text-brand-primary mb-5">Send Us a Message</h2>
            <form onSubmit={handleSubmit} className="space-y-4">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <Input
                  label="Full Name"
                  value={form.name}
                  onChange={(e) => setForm({ ...form, name: e.target.value })}
                  placeholder="Amina Okafor"
                  required
                />
                <Input
                  label="Email Address"
                  type="email"
                  value={form.email}
                  onChange={(e) => setForm({ ...form, email: e.target.value })}
                  placeholder="amina@example.com"
                  required
                />
              </div>
              <Select
                label="Topic"
                value={form.topic}
                onChange={(e) => setForm({ ...form, topic: e.target.value })}
                options={[
                  { value: 'general', label: 'General Inquiry' },
                  { value: 'wallet', label: 'Wallet & Transfers' },
                  { value: 'crypto', label: 'Crypto Trading & USDT' },
                  { value: 'flights', label: 'Flight Bookings' },
                  { value: 'kyc', label: 'KYC & Compliance' },
                  { value: 'business', label: 'Enterprise & Partnerships' },
                ]}
              />
              <div>
                <label className="block text-sm font-medium text-brand-text mb-1.5">Message</label>
                <textarea
                  rows={5}
                  value={form.message}
                  onChange={(e) => setForm({ ...form, message: e.target.value })}
                  placeholder="Tell us how we can help..."
                  required
                  className="input-field resize-none"
                />
              </div>
              <Button type="submit" size="lg" loading={sending} leftIcon={<Send size={16} />}>
                Send Message
              </Button>
            </form>
          </div>
        </div>
      </main>
      <Footer />
    </div>
  )
}

export default ContactPage
