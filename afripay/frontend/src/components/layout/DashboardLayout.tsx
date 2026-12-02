import React, { useState, useRef, useEffect } from 'react'
import { Outlet, Link } from 'react-router-dom'
import {
  LayoutDashboard,
  Wallet,
  ArrowLeftRight,
  Bitcoin,
  Plane,
  Smartphone,
  Wifi,
  Receipt,
  Users,
  LifeBuoy,
  Settings,
  Menu,
  ChevronDown,
  Shield,
  LogOut,
  User as UserIcon,
} from 'lucide-react'
import Sidebar, { type SidebarNavItem } from './Sidebar'
import NotificationDropdown from '../notifications/NotificationDropdown'
import { useAuth } from '../../hooks/useAuth'

const customerNavItems: SidebarNavItem[] = [
  { label: 'Overview', to: '/dashboard', icon: <LayoutDashboard size={18} />, end: true },
  { label: 'Wallets', to: '/dashboard/wallets', icon: <Wallet size={18} /> },
  { label: 'Transactions', to: '/dashboard/transactions', icon: <ArrowLeftRight size={18} /> },
  { label: 'Crypto', to: '/dashboard/crypto', icon: <Bitcoin size={18} /> },
  { label: 'Flights', to: '/dashboard/flights', icon: <Plane size={18} /> },
  { label: 'Airtime', to: '/dashboard/airtime', icon: <Smartphone size={18} /> },
  { label: 'Data Bundles', to: '/dashboard/data', icon: <Wifi size={18} /> },
  { label: 'Bills', to: '/dashboard/bills', icon: <Receipt size={18} /> },
  { label: 'Referrals', to: '/dashboard/referrals', icon: <Users size={18} /> },
  { label: 'Support', to: '/dashboard/support', icon: <LifeBuoy size={18} /> },
  { label: 'Settings', to: '/dashboard/settings', icon: <Settings size={18} /> },
]

const DashboardLayout: React.FC = () => {
  const [mobileOpen, setMobileOpen] = useState(false)
  const [profileOpen, setProfileOpen] = useState(false)
  const profileRef = useRef<HTMLDivElement>(null)
  const { user, logout } = useAuth()

  useEffect(() => {
    const handleClick = (e: MouseEvent) => {
      if (profileRef.current && !profileRef.current.contains(e.target as Node)) {
        setProfileOpen(false)
      }
    }
    document.addEventListener('mousedown', handleClick)
    return () => document.removeEventListener('mousedown', handleClick)
  }, [])

  const fullName = user ? `${user.first_name} ${user.last_name}` : 'Amina Okafor'
  const initials = fullName
    .split(' ')
    .map((p) => p[0])
    .join('')
    .toUpperCase()
    .slice(0, 2)

  return (
    <div className="min-h-screen flex bg-brand-light">
      <Sidebar
        items={customerNavItems}
        brandSubtitle="Personal Banking"
        mobileOpen={mobileOpen}
        onCloseMobile={() => setMobileOpen(false)}
        onLogout={logout}
        footerSlot={
          user?.role === 'admin' || user?.role === 'super_admin' ? (
            <Link
              to="/admin"
              className="flex items-center gap-2.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-white/10 text-emerald-300 hover:bg-white/20 transition-colors"
            >
              <Shield size={15} />
              Switch to Admin Panel
            </Link>
          ) : null
        }
      />

      <div className="flex-1 flex flex-col min-w-0">
        {/* Top Navbar */}
        <header className="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
          <div className="flex items-center gap-3">
            <button
              type="button"
              onClick={() => setMobileOpen(true)}
              className="lg:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100"
              aria-label="Open menu"
            >
              <Menu size={22} />
            </button>
            <div className="hidden sm:flex items-center gap-2 text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1 rounded-full">
              <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" />
              All Systems Operational
            </div>
          </div>

          <div className="flex items-center gap-3">
            <NotificationDropdown />

            {/* Profile Dropdown */}
            <div className="relative" ref={profileRef}>
              <button
                type="button"
                onClick={() => setProfileOpen((o) => !o)}
                className="flex items-center gap-2.5 p-1.5 pr-3 rounded-xl hover:bg-slate-100 transition-colors"
              >
                <div className="w-9 h-9 rounded-xl bg-brand-primary text-brand-accent font-bold text-sm flex items-center justify-center">
                  {initials}
                </div>
                <div className="hidden sm:block text-left">
                  <p className="text-sm font-semibold text-brand-primary leading-tight">
                    {fullName}
                  </p>
                  <p className="text-[11px] text-slate-500">
                    KYC Tier {user?.kyc_level ?? 1}
                  </p>
                </div>
                <ChevronDown size={16} className="text-slate-400" />
              </button>

              {profileOpen && (
                <div className="absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-2xl border border-slate-100 py-2 z-50 animate-fade-in">
                  <div className="px-4 py-2 border-b border-slate-100">
                    <p className="text-sm font-semibold text-brand-primary truncate">{fullName}</p>
                    <p className="text-xs text-slate-500 truncate">{user?.email ?? 'amina@sharpkash.com'}</p>
                  </div>
                  <Link
                    to="/dashboard/settings"
                    onClick={() => setProfileOpen(false)}
                    className="flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50"
                  >
                    <UserIcon size={16} className="text-slate-400" />
                    Profile &amp; Security
                  </Link>
                  <Link
                    to="/dashboard/support"
                    onClick={() => setProfileOpen(false)}
                    className="flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50"
                  >
                    <LifeBuoy size={16} className="text-slate-400" />
                    Help &amp; Support
                  </Link>
                  <button
                    type="button"
                    onClick={logout}
                    className="w-full flex items-center gap-2.5 px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 border-t border-slate-100 mt-1"
                  >
                    <LogOut size={16} />
                    Sign Out
                  </button>
                </div>
              )}
            </div>
          </div>
        </header>

        {/* Main Content */}
        <main className="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
          <Outlet />
        </main>
      </div>
    </div>
  )
}

export default DashboardLayout
