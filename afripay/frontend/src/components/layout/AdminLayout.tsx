import React, { useState } from 'react'
import { Outlet, Link } from 'react-router-dom'
import {
  LayoutDashboard,
  Users,
  ArrowLeftRight,
  ShieldCheck,
  Bitcoin,
  Plane,
  Settings,
  Menu,
  ArrowLeft,
} from 'lucide-react'
import Sidebar, { type SidebarNavItem } from './Sidebar'
import NotificationDropdown from '../notifications/NotificationDropdown'
import Badge from '../ui/Badge'
import { useAuth } from '../../hooks/useAuth'

const adminNavItems: SidebarNavItem[] = [
  { label: 'Overview', to: '/admin', icon: <LayoutDashboard size={18} />, end: true },
  { label: 'Users', to: '/admin/users', icon: <Users size={18} /> },
  { label: 'Transactions', to: '/admin/transactions', icon: <ArrowLeftRight size={18} /> },
  { label: 'KYC Queue', to: '/admin/kyc', icon: <ShieldCheck size={18} /> },
  { label: 'Crypto Orders', to: '/admin/crypto', icon: <Bitcoin size={18} /> },
  { label: 'Flight Bookings', to: '/admin/flights', icon: <Plane size={18} /> },
  { label: 'Platform Settings', to: '/admin/settings', icon: <Settings size={18} /> },
]

const AdminLayout: React.FC = () => {
  const [mobileOpen, setMobileOpen] = useState(false)
  const { user, logout } = useAuth()

  return (
    <div className="min-h-screen flex bg-brand-light">
      <Sidebar
        items={adminNavItems}
        brandSubtitle="Admin Console"
        mobileOpen={mobileOpen}
        onCloseMobile={() => setMobileOpen(false)}
        onLogout={logout}
        footerSlot={
          <Link
            to="/dashboard"
            className="flex items-center gap-2.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-white/10 text-slate-200 hover:bg-white/20 transition-colors"
          >
            <ArrowLeft size={15} />
            Customer Dashboard
          </Link>
        }
      />

      <div className="flex-1 flex flex-col min-w-0">
        <header className="sticky top-0 z-30 bg-white border-b border-slate-200 px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
          <div className="flex items-center gap-3">
            <button
              type="button"
              onClick={() => setMobileOpen(true)}
              className="lg:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100"
            >
              <Menu size={22} />
            </button>
            <Badge variant="info" dot>
              Admin Operations
            </Badge>
          </div>

          <div className="flex items-center gap-4">
            <NotificationDropdown />
            <div className="flex items-center gap-2.5">
              <div className="w-8 h-8 rounded-lg bg-brand-primary text-brand-accent font-bold text-xs flex items-center justify-center">
                AD
              </div>
              <div className="hidden sm:block">
                <p className="text-sm font-semibold text-brand-primary leading-tight">
                  {user ? `${user.first_name} ${user.last_name}` : 'System Administrator'}
                </p>
                <p className="text-[11px] text-slate-500 capitalize">
                  {user?.role?.replace('_', ' ') ?? 'Super Admin'}
                </p>
              </div>
            </div>
          </div>
        </header>

        <main className="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
          <Outlet />
        </main>
      </div>
    </div>
  )
}

export default AdminLayout
