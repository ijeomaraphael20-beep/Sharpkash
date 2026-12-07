import React from 'react'
import { NavLink, Link } from 'react-router-dom'
import { ShieldCheck, X, LogOut } from 'lucide-react'
import { clsx } from 'clsx'

export interface SidebarNavItem {
  label: string
  to: string
  icon: React.ReactNode
  end?: boolean
}

interface SidebarProps {
  items: SidebarNavItem[]
  brandSubtitle?: string
  mobileOpen: boolean
  onCloseMobile: () => void
  onLogout: () => void
  footerSlot?: React.ReactNode
}

const Sidebar: React.FC<SidebarProps> = ({
  items,
  brandSubtitle = 'Customer Portal',
  mobileOpen,
  onCloseMobile,
  onLogout,
  footerSlot,
}) => {
  const renderContent = () => (
    <div className="flex flex-col h-full bg-[#FAF8F2] text-[#1F2D21] border-r border-[#E2DED0] w-64">
      {/* Brand header */}
      <div className="flex items-center justify-between px-5 py-5 border-b border-[#E2DED0]">
        <Link to="/" className="flex items-center gap-2.5">
          <div className="w-9 h-9 rounded-xl bg-[#8FA882] flex items-center justify-center shadow-sm">
            <ShieldCheck size={20} className="text-[#FAF8F2]" strokeWidth={2.4} />
          </div>
          <div>
            <span className="text-lg font-extrabold tracking-tight block leading-none text-[#1F2D21]">
              Sharp<span className="text-[#5E7A53]">Kash</span>
            </span>
            <span className="text-[10px] text-[#5E6C5E] uppercase tracking-wider">
              {brandSubtitle}
            </span>
          </div>
        </Link>
        <button
          type="button"
          onClick={onCloseMobile}
          className="lg:hidden p-1.5 rounded-lg text-[#4E5C4E] hover:text-[#1F2D21] hover:bg-[#EBE7DA]"
        >
          <X size={20} />
        </button>
      </div>

      {/* Navigation */}
      <nav className="flex-1 overflow-y-auto px-3 py-4 space-y-1">
        {items.map((item) => (
          <NavLink
            key={item.to}
            to={item.to}
            end={item.end}
            onClick={onCloseMobile}
            className={({ isActive }) =>
              clsx(
                'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-200',
                isActive
                  ? 'bg-[#8FA882] text-[#FAF8F2] shadow-sm font-semibold'
                  : 'text-[#4E5C4E] hover:text-[#1F2D21] hover:bg-[#E8EFE4]'
              )
            }
          >
            <span className="flex-shrink-0">{item.icon}</span>
            <span>{item.label}</span>
          </NavLink>
        ))}
      </nav>

      {/* Footer slot & logout */}
      <div className="p-3 border-t border-[#E2DED0] space-y-2">
        {footerSlot}
        <button
          type="button"
          onClick={onLogout}
          className="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-red-700 hover:bg-red-50 transition-colors"
        >
          <LogOut size={18} />
          <span>Sign Out</span>
        </button>
      </div>
    </div>
  )

  return (
    <>
      {/* Desktop sidebar */}
      <aside className="hidden lg:flex lg:flex-shrink-0 sticky top-0 h-screen">
        {renderContent()}
      </aside>

      {/* Mobile drawer */}
      {mobileOpen && (
        <div className="fixed inset-0 z-50 lg:hidden flex">
          <div
            className="fixed inset-0 bg-black/60 backdrop-blur-sm"
            onClick={onCloseMobile}
          />
          <div className="relative z-10 flex h-full">{renderContent()}</div>
        </div>
      )}
    </>
  )
}

export default Sidebar
