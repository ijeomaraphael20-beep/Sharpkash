import React from 'react'
import { Navigate, useLocation } from 'react-router-dom'
import Spinner from '../ui/Spinner'
import { useAuth } from '../../hooks/useAuth'

interface AdminRouteProps {
  children: React.ReactNode
}

const AdminRoute: React.FC<AdminRouteProps> = ({ children }) => {
  const { user, token, isLoading } = useAuth()
  const location = useLocation()

  if (isLoading) {
    return (
      <div className="min-h-screen flex flex-col items-center justify-center bg-brand-light gap-3">
        <Spinner size="lg" color="accent" />
        <p className="text-sm text-slate-500 font-medium">Verifying admin privileges...</p>
      </div>
    )
  }

  if (!token) {
    return <Navigate to="/login" state={{ from: location }} replace />
  }

  const storedUserRaw = localStorage.getItem('afripay_user')
  const storedRole = storedUserRaw ? (JSON.parse(storedUserRaw) as { role?: string })?.role : undefined
  const role = user?.role ?? storedRole

  if (role && role !== 'admin' && role !== 'super_admin') {
    return <Navigate to="/dashboard" replace />
  }

  return <>{children}</>
}

export default AdminRoute
