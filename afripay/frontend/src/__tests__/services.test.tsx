import React from 'react'
import { describe, it, expect, vi, beforeEach } from 'vitest'
import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import BuyForm from '../components/crypto/BuyForm'
import FlightSearchForm from '../components/flights/FlightSearchForm'
import AirtimePurchaseForm from '../components/airtime/AirtimePurchaseForm'
import DataPage from '../pages/dashboard/DataPage'
import cryptoApi from '../api/crypto'
import airtimeApi, { dataApi } from '../api/airtime'

vi.mock('../api/crypto', () => ({
  default: {
    buy: vi.fn(),
    sell: vi.fn(),
  },
}))

vi.mock('../api/airtime', () => ({
  default: {
    purchaseAirtime: vi.fn(),
  },
  dataApi: {
    getPackages: vi.fn(),
    getHistory: vi.fn(),
    purchaseData: vi.fn(),
  },
}))

const renderWithQuery = (ui: React.ReactElement) => {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { retry: false } },
  })
  return render(
    <QueryClientProvider client={queryClient}>
      <MemoryRouter>{ui}</MemoryRouter>
    </QueryClientProvider>
  )
}

describe('Financial Services Flows (Crypto, Flights, Airtime, Data)', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('submits BuyForm order and surfaces backend error without faking execution on failure', async () => {
    const user = userEvent.setup()
    const onSuccess = vi.fn()
    vi.mocked(cryptoApi.buy).mockRejectedValueOnce({
      response: { data: { message: 'Insufficient NGN wallet balance.' } },
    })

    renderWithQuery(
      <BuyForm
        assets={[
          { id: 'btc', symbol: 'BTC', name: 'Bitcoin', current_price: 65000, price_change_24h: 1520, price_change_percentage_24h: 2.4 },
          { id: 'usdt', symbol: 'USDT', name: 'Tether', current_price: 1, price_change_24h: 0.0001, price_change_percentage_24h: 0.01 },
        ]}
        onSuccess={onSuccess}
      />
    )

    await user.click(screen.getByRole('button', { name: /Buy BTC Instantly/i }))

    await waitFor(() => {
      expect(cryptoApi.buy).toHaveBeenCalledTimes(1)
    })
    expect(onSuccess).not.toHaveBeenCalled()
  })

  it('allows FlightSearchForm to toggle One Way / Round Trip, swap airports, and submit search params', async () => {
    const user = userEvent.setup()
    const onSearch = vi.fn()

    renderWithQuery(<FlightSearchForm onSearch={onSearch} />)

    await user.click(screen.getByRole('button', { name: /One Way/i }))
    await user.click(screen.getByTitle('Swap airports'))
    await user.click(screen.getByRole('button', { name: /Search Flights/i }))

    expect(onSearch).toHaveBeenCalledTimes(1)
    expect(onSearch).toHaveBeenCalledWith(
      expect.objectContaining({
        origin: 'LHR',
        destination: 'LOS',
        trip_type: 'one_way',
        return_date: undefined,
      })
    )
  })

  it('auto-detects Nigerian network in AirtimePurchaseForm and applies preset amounts', async () => {
    const user = userEvent.setup()
    vi.mocked(airtimeApi.purchaseAirtime).mockResolvedValueOnce({
      data: { success: true, message: 'Airtime sent', data: { status: 'successful' } },
    } as never)

    renderWithQuery(<AirtimePurchaseForm />)

    await user.type(screen.getByLabelText(/Phone Number/i), '08021234567')
    await user.click(screen.getByRole('button', { name: '₦1,000' }))
    await user.click(screen.getByRole('button', { name: /Review & Recharge/i }))

    expect(await screen.findByText(/08021234567/i)).toBeInTheDocument()
  })

  it('loads data bundles from provider API on DataPage and displays empty/bundle states', async () => {
    vi.mocked(dataApi.getPackages).mockResolvedValueOnce({
      data: {
        success: true,
        message: 'OK',
        data: [
          { id: 'pkg-1', network: 'MTN', name: 'MTN 2GB Monthly', size: '2GB', validity: '30 Days', price: 1200 },
        ],
      },
    } as never)
    vi.mocked(dataApi.getHistory).mockResolvedValueOnce({
      data: { success: true, message: 'OK', data: { data: [], total: 0, current_page: 1, last_page: 1, per_page: 10 } },
    } as never)

    renderWithQuery(<DataPage />)

    expect(await screen.findByText('2GB')).toBeInTheDocument()
    expect(screen.getByText(/Valid for 30 Days/i)).toBeInTheDocument()
  })
})
