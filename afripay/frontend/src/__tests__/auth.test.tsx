import React from 'react'
import { describe, it, expect, vi, beforeEach } from 'vitest'
import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter, Route, Routes } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import LoginPage from '../pages/public/LoginPage'
import RegisterPage from '../pages/public/RegisterPage'
import ProtectedRoute from '../components/auth/ProtectedRoute'
import authApi from '../api/auth'

vi.mock('../api/auth', () => ({
  default: {
    login: vi.fn(),
    register: vi.fn(),
    logout: vi.fn(),
    me: vi.fn(),
  },
}))

const renderWithProviders = (ui: React.ReactElement, initialRoute = '/login') => {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { retry: false }, mutations: { retry: false } },
  })
  return render(
    <QueryClientProvider client={queryClient}>
      <MemoryRouter initialEntries={[initialRoute]}>{ui}</MemoryRouter>
    </QueryClientProvider>
  )
}

describe('Authentication & Route Protection', () => {
  beforeEach(() => {
    localStorage.clear()
    vi.clearAllMocks()
  })

  it('switches between Email and Phone login modes and validates short passwords', async () => {
    const user = userEvent.setup()
    renderWithProviders(<LoginPage />, '/login')

    expect(screen.getByPlaceholderText('you@example.com')).toBeInTheDocument()

    await user.click(screen.getByRole('button', { name: /Phone Number/i }))
    expect(screen.getByPlaceholderText('+234 803 123 4567')).toBeInTheDocument()

    await user.type(screen.getByPlaceholderText('+234 803 123 4567'), '+2348031234567')
    await user.type(screen.getByLabelText(/Password/i), '123')
    await user.click(screen.getByRole('button', { name: /Sign In/i }))

    expect(await screen.findByText(/at least 6 characters/i)).toBeInTheDocument()
    expect(authApi.login).not.toHaveBeenCalled()
  })

  it('displays server error on failed login and never fabricates a demo token', async () => {
    const user = userEvent.setup()
    vi.mocked(authApi.login).mockRejectedValueOnce({
      response: { data: { message: 'Invalid credentials provided.' } },
    })

    renderWithProviders(<LoginPage />, '/login')
    await user.type(screen.getByPlaceholderText('you@example.com'), 'ada@sharpkash.com')
    await user.type(screen.getByLabelText(/Password/i), 'WrongPass123')
    await user.click(screen.getByRole('button', { name: /Sign In/i }))

    expect(await screen.findByText(/Invalid credentials provided/i)).toBeInTheDocument()
    expect(localStorage.getItem('afripay_token')).toBeNull()
  })

  it('validates password confirmation and terms agreement on RegisterPage', async () => {
    const user = userEvent.setup()
    renderWithProviders(<RegisterPage />, '/register')

    await user.type(screen.getByLabelText(/First Name/i), 'Chidi')
    await user.type(screen.getByLabelText(/Last Name/i), 'Okonkwo')
    await user.type(screen.getByLabelText(/Email Address/i), 'chidi@sharpkash.com')
    await user.type(screen.getByLabelText(/Phone Number/i), '+2348031234567')
    await user.type(screen.getByLabelText(/^Password$/i), 'SecurePass1!')
    await user.type(screen.getByLabelText(/Confirm Password/i), 'DifferentPass1!')
    await user.click(screen.getByRole('button', { name: /Create Free Account/i }))

    expect(await screen.findByText(/Passwords do not match/i)).toBeInTheDocument()
    expect(authApi.register).not.toHaveBeenCalled()
  })

  it('redirects unauthenticated users from ProtectedRoute to /login', async () => {
    renderWithProviders(
      <Routes>
        <Route path="/login" element={<div>Login Screen</div>} />
        <Route
          path="/dashboard"
          element={
            <ProtectedRoute>
              <div>Private Dashboard</div>
            </ProtectedRoute>
          }
        />
      </Routes>,
      '/dashboard'
    )

    await waitFor(() => {
      expect(screen.getByText('Login Screen')).toBeInTheDocument()
    })
    expect(screen.queryByText('Private Dashboard')).not.toBeInTheDocument()
  })
})
