import React, { useState, useEffect, useMemo } from 'react'
import { useLocation } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { Bitcoin, TrendingUp, Download, Upload } from 'lucide-react'
import PageHeader from '../../components/common/PageHeader'
import CryptoPriceCard from '../../components/crypto/CryptoPriceCard'
import BuyForm from '../../components/crypto/BuyForm'
import SellForm from '../../components/crypto/SellForm'
import UsdtDepositForm from '../../components/crypto/UsdtDepositForm'
import UsdtWithdrawForm from '../../components/crypto/UsdtWithdrawForm'
import EmptyState from '../../components/common/EmptyState'
import ErrorMessage from '../../components/common/ErrorMessage'
import Spinner from '../../components/ui/Spinner'
import Tabs from '../../components/ui/Tabs'
import TransactionStatus from '../../components/transactions/TransactionStatus'
import { useCrypto } from '../../hooks/useCrypto'
import { useWallets } from '../../hooks/useWallets'
import cryptoApi from '../../api/crypto'
import { formatCurrency, formatDate } from '../../utils/format'

const CryptoPage: React.FC = () => {
  const location = useLocation()
  const { assets: assetsQuery } = useCrypto()
  const walletsQuery = useWallets()
  const ordersQuery = useQuery({
    queryKey: ['crypto', 'orders'],
    queryFn: async () => {
      const res = await cryptoApi.getOrders({ page: 1 })
      return res.data.data
    },
  })

  const [activeTab, setActiveTab] = useState('buy')
  const [selectedSymbol, setSelectedSymbol] = useState('BTC')

  const assets = assetsQuery.data ?? []
  const wallets = walletsQuery.data ?? []
  const orders = ordersQuery.data?.data ?? []

  const usdtWallet = wallets.find((w) => w.currency === 'USDT')
  const totalCryptoUsd = useMemo(() => {
    const priceBySymbol = new Map(assets.map((a) => [a.symbol, Number(a.current_price) || 0]))
    return wallets
      .filter((w) => ['BTC', 'ETH', 'USDT'].includes(w.currency))
      .reduce((sum, w) => {
        const price = w.currency === 'USDT' ? 1 : (priceBySymbol.get(w.currency) ?? 0)
        return sum + (Number(w.available_balance) || 0) * price
      }, 0)
  }, [wallets, assets])

  useEffect(() => {
    const state = location.state as { tab?: string } | null
    if (state?.tab) setActiveTab(state.tab)
  }, [location.state])

  return (
    <div className="space-y-6">
      <PageHeader
        title="Crypto Trading & USDT Desk"
        subtitle="Instant liquidity for BTC, ETH, and multi-network USDT (TRC20 / ERC20 / BEP20)"
      />

      {/* Portfolio Summary */}
      <div className="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div className="bg-brand-primary text-white rounded-xl shadow-lg p-5">
          <p className="text-xs text-slate-300 uppercase">Total Crypto Value</p>
          <p className="text-2xl font-extrabold mt-1">
            {walletsQuery.isLoading ? '...' : formatCurrency(totalCryptoUsd, 'USD')}
          </p>
          <p className="text-xs text-emerald-400 mt-1">Authoritative ledger holdings</p>
        </div>
        <div className="bg-white rounded-xl shadow-lg p-5 border border-slate-100">
          <p className="text-xs text-slate-500 uppercase">BTC Balance</p>
          <p className="text-2xl font-extrabold text-brand-primary mt-1">
            {formatCurrency(wallets.find((w) => w.currency === 'BTC')?.available_balance ?? 0, 'BTC')}
          </p>
          <p className="text-xs text-slate-400 mt-1">Available for instant trade</p>
        </div>
        <div className="bg-white rounded-xl shadow-lg p-5 border border-slate-100">
          <p className="text-xs text-slate-500 uppercase">Available USDT</p>
          <p className="text-2xl font-extrabold text-brand-primary mt-1">
            {formatCurrency(usdtWallet?.available_balance ?? 0, 'USDT')}
          </p>
          <p className="text-xs text-slate-400 mt-1">TRC20 / ERC20 / BEP20 Ready</p>
        </div>
      </div>

      {/* Live Price Ticker */}
      {assetsQuery.isLoading ? (
        <div className="bg-white rounded-xl shadow-lg p-8 flex justify-center">
          <Spinner size="lg" />
        </div>
      ) : assetsQuery.isError ? (
        <ErrorMessage
          title="Live Crypto Market Rates Unavailable"
          message="Could not fetch current BTC, ETH, and USDT market quotes."
          onRetry={() => assetsQuery.refetch()}
        />
      ) : assets.length === 0 ? (
        <div className="bg-white rounded-xl shadow-lg">
          <EmptyState title="No Crypto Assets Active" description="Supported digital assets will appear here once configured." />
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
          {assets.map((asset) => (
            <CryptoPriceCard
              key={asset.symbol}
              asset={asset}
              selected={selectedSymbol === asset.symbol}
              onClick={() => setSelectedSymbol(asset.symbol)}
            />
          ))}
        </div>
      )}

      {/* Trade & USDT Deposit/Withdraw Desk */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div className="lg:col-span-6 bg-white rounded-xl shadow-lg p-6">
          <Tabs
            variant="pill"
            activeTab={activeTab}
            onChange={setActiveTab}
            className="mb-6 flex-wrap"
            tabs={[
              { id: 'buy', label: 'Buy', icon: <Bitcoin size={15} /> },
              { id: 'sell', label: 'Sell', icon: <TrendingUp size={15} /> },
              { id: 'deposit', label: 'Deposit USDT', icon: <Download size={15} /> },
              { id: 'withdraw', label: 'Withdraw USDT', icon: <Upload size={15} /> },
            ]}
          />

          {activeTab === 'buy' && <BuyForm assets={assets} />}
          {activeTab === 'sell' && <SellForm assets={assets} />}
          {activeTab === 'deposit' && <UsdtDepositForm />}
          {activeTab === 'withdraw' && (
            <UsdtWithdrawForm
              availableUsdt={usdtWallet ? Number(usdtWallet.available_balance) || 0 : undefined}
            />
          )}
        </div>

        {/* Crypto Order History */}
        <div className="lg:col-span-6 bg-white rounded-xl shadow-lg p-6">
          <h2 className="text-base font-bold text-brand-primary mb-1">Crypto Transaction History</h2>
          <p className="text-xs text-slate-500 mb-4">Your recent buy, sell, and USDT settlement orders</p>

          {ordersQuery.isLoading ? (
            <div className="py-12 flex justify-center">
              <Spinner size="md" />
            </div>
          ) : ordersQuery.isError ? (
            <ErrorMessage
              title="Order History Unavailable"
              message="Could not retrieve your crypto order history."
              onRetry={() => ordersQuery.refetch()}
            />
          ) : orders.length === 0 ? (
            <EmptyState
              title="No crypto orders yet"
              description="Your executed buy, sell, and withdrawal orders will appear here."
              className="py-8"
            />
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="border-b border-slate-100 text-left text-xs uppercase text-slate-400">
                    <th className="py-2.5 pr-3">Date</th>
                    <th className="py-2.5 pr-3">Order</th>
                    <th className="py-2.5 pr-3">Amount</th>
                    <th className="py-2.5 pr-3">Total</th>
                    <th className="py-2.5 text-right">Status</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-50">
                  {orders.map((ord) => (
                    <tr key={ord.id} className="hover:bg-slate-50">
                      <td className="py-3 pr-3 text-xs text-slate-500">{formatDate(ord.created_at)}</td>
                      <td className="py-3 pr-3">
                        <span
                          className={`text-xs font-bold uppercase px-2 py-0.5 rounded ${
                            ord.type === 'buy'
                              ? 'bg-emerald-50 text-emerald-700'
                              : 'bg-rose-50 text-rose-700'
                          }`}
                        >
                          {ord.type} {ord.asset}
                        </span>
                      </td>
                      <td className="py-3 pr-3 font-mono text-xs font-semibold">
                        {ord.amount} {ord.asset}
                      </td>
                      <td className="py-3 pr-3 font-semibold text-brand-primary">
                        {formatCurrency(ord.total, 'NGN')}
                      </td>
                      <td className="py-3 text-right">
                        <TransactionStatus status={ord.status} />
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      </div>
    </div>
  )
}

export default CryptoPage
