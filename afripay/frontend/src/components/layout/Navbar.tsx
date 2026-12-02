import React, { useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import { Menu, X, ShieldCheck, ArrowRight } from 'lucide-react'
import Button from '../ui/Button'

const navLinks = [
  { label: 'Services', href: '/#services' },
  { label: 'About', href: '/about' },
  { label: 'Fees', href: '/fees' },
  { label: 'Help Center', href: '/help' },
  { label: 'Contact', href: '/contact' },
]

const Navbar: React.FC = () => {
  const [mobileOpen, setMobileOpen] = useState(false)
  const location = useLocation()
  const isHome = location.pathname === '/'

  return (
    <header
      className={`sticky top-0 z-40 transition-all duration-200 ${
        isHome
          ? 'bg-brand-primary/95 backdrop-blur-md border-b border-white/10 text-white'
          : 'bg-brand-primary text-white border-b border-white/10 shadow-md'
      }`}
    >
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="flex items-center justify-between h-18 py-3.5">
          {/* Logo */}
          <Link to="/" className="flex items-center gap-2.5 group">
            <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-brand-accent to-emerald-400 flex items-center justify-center shadow-glow">
              <ShieldCheck size={20} className="text-brand-primary" strokeWidth={2.5} />
            </div>
            <div className="flex flex-col">
              <span className="text-xl font-extrabold tracking-tight text-white">
                Sharp<span className="text-brand-accent">Kash</span>
              </span>
              <span className="text-[10px] text-slate-400 -mt-1 tracking-wider uppercase">
                Banking Without Borders
              </span>
            </div>
          </Link>

          {/* Desktop Navigation */}
          <nav className="hidden md:flex items-center gap-7">
            {navLinks.map((link) =>
              link.href.startsWith('/#') ? (
                <a
                  key={link.label}
                  href={link.href}
                  className="text-sm font-medium text-slate-300 hover:text-brand-accent transition-colors"
                >
                  {link.label}
                </a>
              ) : (
                <Link
                  key={link.label}
                  to={link.href}
                  className={`text-sm font-medium transition-colors ${
                    location.pathname === link.href
                      ? 'text-brand-accent'
                      : 'text-slate-300 hover:text-white'
                  }`}
                >
                  {link.label}
                </Link>
              )
            )}
          </nav>

          {/* Desktop CTAs */}
          <div className="hidden md:flex items-center gap-3">
            <Link
              to="/login"
              className="px-4 py-2 text-sm font-semibold text-white hover:text-brand-accent transition-colors"
            >
              Log In
            </Link>
            <Link to="/register">
              <Button size="sm" rightIcon={<ArrowRight size={15} />}>
                Get Started
              </Button>
            </Link>
          </div>

          {/* Mobile Hamburger */}
          <button
            type="button"
            onClick={() => setMobileOpen((o) => !o)}
            className="md:hidden p-2 rounded-lg text-slate-300 hover:text-white hover:bg-white/10 transition-colors"
            aria-label="Toggle Menu"
          >
            {mobileOpen ? <X size={24} /> : <Menu size={24} />}
          </button>
        </div>
      </div>

      {/* Mobile Drawer */}
      {mobileOpen && (
        <div className="md:hidden bg-brand-primary border-t border-white/10 px-4 pt-2 pb-6 space-y-2 animate-fade-in">
          {navLinks.map((link) =>
            link.href.startsWith('/#') ? (
              <a
                key={link.label}
                href={link.href}
                onClick={() => setMobileOpen(false)}
                className="block px-3 py-2.5 rounded-lg text-sm font-medium text-slate-200 hover:bg-white/10"
              >
                {link.label}
              </a>
            ) : (
              <Link
                key={link.label}
                to={link.href}
                onClick={() => setMobileOpen(false)}
                className="block px-3 py-2.5 rounded-lg text-sm font-medium text-slate-200 hover:bg-white/10"
              >
                {link.label}
              </Link>
            )
          )}
          <div className="pt-3 border-t border-white/10 flex flex-col gap-2">
            <Link to="/login" onClick={() => setMobileOpen(false)}>
              <Button variant="outline" fullWidth>
                Log In
              </Button>
            </Link>
            <Link to="/register" onClick={() => setMobileOpen(false)}>
              <Button fullWidth>Get Started Free</Button>
            </Link>
          </div>
        </div>
      )}
    </header>
  )
}

export default Navbar
