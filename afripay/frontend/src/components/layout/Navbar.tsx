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
          ? 'bg-[#FAF8F2]/95 backdrop-blur-md border-b border-[#E2DED0] text-[#1F2D21]'
          : 'bg-[#FAF8F2] text-[#1F2D21] border-b border-[#E2DED0] shadow-sm'
      }`}
    >
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="flex items-center justify-between h-18 py-3.5">
          {/* Logo */}
          <Link to="/" className="flex items-center gap-2.5 group">
            <div className="w-9 h-9 rounded-xl bg-[#8FA882] flex items-center justify-center shadow-sm">
              <ShieldCheck size={20} className="text-[#FAF8F2]" strokeWidth={2.4} />
            </div>
            <div className="flex flex-col">
              <span className="text-xl font-extrabold tracking-tight text-[#1F2D21]">
                Sharp<span className="text-[#5E7A53]">Kash</span>
              </span>
              <span className="text-[10px] text-[#5E6C5E] -mt-1 tracking-wider uppercase">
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
                  className="text-sm font-medium text-[#4E5C4E] hover:text-[#1F2D21] transition-colors"
                >
                  {link.label}
                </a>
              ) : (
                <Link
                  key={link.label}
                  to={link.href}
                  className={`text-sm font-medium transition-colors ${
                    location.pathname === link.href
                      ? 'text-[#1F2D21] font-semibold'
                      : 'text-[#4E5C4E] hover:text-[#1F2D21]'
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
              className="px-4 py-2 text-sm font-semibold text-[#1F2D21] hover:text-[#5E7A53] transition-colors"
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
            className="md:hidden p-2 rounded-lg text-[#1F2D21] hover:bg-[#EBE7DA] transition-colors"
            aria-label="Toggle Menu"
          >
            {mobileOpen ? <X size={24} /> : <Menu size={24} />}
          </button>
        </div>
      </div>

      {/* Mobile Drawer */}
      {mobileOpen && (
        <div className="md:hidden bg-[#FAF8F2] border-t border-[#E2DED0] px-4 pt-2 pb-6 space-y-2 animate-fade-in">
          {navLinks.map((link) =>
            link.href.startsWith('/#') ? (
              <a
                key={link.label}
                href={link.href}
                onClick={() => setMobileOpen(false)}
                className="block px-3 py-2.5 rounded-lg text-sm font-medium text-[#1F2D21] hover:bg-[#E8EFE4]"
              >
                {link.label}
              </a>
            ) : (
              <Link
                key={link.label}
                to={link.href}
                onClick={() => setMobileOpen(false)}
                className="block px-3 py-2.5 rounded-lg text-sm font-medium text-[#1F2D21] hover:bg-[#E8EFE4]"
              >
                {link.label}
              </Link>
            )
          )}
          <div className="pt-3 border-t border-[#E2DED0] flex flex-col gap-2">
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
