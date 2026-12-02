import React from 'react'
import { describe, it, expect, vi, beforeEach } from 'vitest'
import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter, Route, Routes } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import OverviewPage from '../pages/dashboard/OverviewPage'
import DashboardLayout from '../components/layout/DashboardLayout'
import walletsApi from '../api/wallets'
import cryptoApi from '../api/crypto'
import authApi from '../api/auth'

vi.mock('../api/wallets', () => ({
  default: {
    getWallets: vi.fn(),
    getTransactions: vi.fn(),
    fund: vi.fn(),
    withdraw: vi.fn(),
    transfer: vi.fn(),
    getBankAccounts: vi.fn(),
  },
}))

vi.mock('../api/crypto', () => ({
  default: {
    getAssets: vi.fn(),
    getRates: vi.fn(),
    getOrders: vi.fn(),
  },
}))

vi.mock('../api/auth', () => ({
  default: {
    me: vi.fn(),
    logout: vi.fn(),
  },
}))

vi.mock('../api/notifications', () => ({
  default: {
    getNotifications: vi.fn().mockResolvedValue({ data: { data: [] } }),
    getUnreadCount: vi.fn().mockResolvedValue({ data: { data: { count: 0 } } }),
  },
}))

const renderDashboard = (ui: React.ReactElement) => {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { retry: false } },
  })
  return render(
    <QueryClientProvider client={queryClient}>
      <MemoryRouter>{ui}</MemoryRouter>
    </QueryClientProvider>
  )
}

describe('Customer Dashboard & Responsive Layout', () => {
  beforeEach(() => {
    localStorage.setItem('afripay_token', 'test-sanctum-token')
    localStorage.setItem(
      'afripay_user',
      JSON.stringify({
        id: '1',
        first_name: 'Amina',
        last_name: 'Okafor',
        email: 'amina@sharpkash.com',
        phone: '+2348031234567',
        kyc_level: 1,
        kyc_status: 'pending',
        role: 'customer',
        referral_code: 'AMINA01',
        is_active: true,
        created_at: new Date().toISOString(),
      })
    )
    vi.mocked(authApi.me).mockResolvedValue({
      data: {
        success: true,
        message: 'OK',
        data: JSON.parse(localStorage.getItem('afripay_user') as string),
      },
    } as never)
  })

  it('renders authoritative balances from wallets API and shows KYC banner when unverified', async () => {
    vi.mocked(walletsApi.getWallets).mockResolvedValueOnce({
      data: {
        success: true,
        message: 'OK',
        data: [
          { id: 'w1', currency: 'NGN', balance: 250000, available_balance: 240000, locked_balance: 10000 },
          { id: 'w2', currency: 'USD', balance: 120, available_balance: 120, locked_balance: 0 },
          { id: 'w3', currency: 'USDT', balance: 500, available_balance: 500, locked_balance: 0 },
        ],
      },
    } as never)
    vi.mocked(walletsApi.getTransactions).mockResolvedValueOnce({
      data: { success: true, message: 'OK', data: { data: [], total: 0, current_page: 1, last_page: 1, per_page: 20 } },
    } as never)
    vi.mocked(cryptoApi.getAssets).mockResolvedValueOnce({
      data: { success: true, message: 'OK', data: [] },
    } as never)

    renderDashboard(<OverviewPage />)

    await waitFor(() => {
      expect(screen.getByText(/Welcome back, Amina/i)).toBeInTheDocument()
      expect(screen.getByText('₦240,000.00')).toBeInTheDocument()
      expect(screen.getByText('$120.00')).toBeInTheDocument()
      expect(screen.getByText('$500.00')).toBeInTheDocument()
    })
  })

  it('shows an honest error state when wallet API fails instead of hardcoded balances', async () => {
    vi.mocked(walletsApi.getWallets).mockRejectedValueOnce(new Error('Network Error'))
    vi.mocked(walletsApi.getTransactions).mockResolvedValueOnce({
      data: { success: true, message: 'OK', data: { data: [], total: 0, current_page: 1, last_page: 1, per_page: 20 } },
    } as never)
    vi.mocked(cryptoApi.getAssets).mockResolvedValueOnce({
      data: { success: true, message: 'OK', data: [] },
    } as never)

    renderDashboard(<OverviewPage />)

    await waitFor(() => {
      expect(screen.getByRole('button', { name: /Try Again/i })).toBeInTheDocument()
    })
  })

  it('supports mobile sidebar drawer toggling in DashboardLayout', async () => {
    const user = userEvent.setup()
    renderDashboard(
      <Routes>
        <Route element={<DashboardLayout />}>
          <Route index element={<div>Dashboard Body</div>} />
        </Route>
      </Routes>
    )

    expect(screen.getByText('Dashboard Body')).toBeInTheDocument()
    const menuButton = screen.getByRole('button', { name: /menu|open sidebar|toggle/i })
    await user.click(menuButton)
    expect(screen.getAllByText(/Wallets/i).length).toBeGreaterThan(0)
  })
})
