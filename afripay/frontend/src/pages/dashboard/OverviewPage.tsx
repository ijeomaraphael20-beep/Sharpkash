import React, { useState, useMemo } from 'react'
import { Link } from 'react-router-dom'
import { useQueryClient } from '@tanstack/react-query'
import { Wallet, DollarSign, Bitcoin, ShieldAlert, Mail, ArrowRight } from 'lucide-react'
import BalanceCard from '../../components/dashboard/BalanceCard'
import QuickActions from '../../components/dashboard/QuickActions'
import RecentTransactions from '../../components/dashboard/RecentTransactions'
import TransactionChart, { type ChartPoint } from '../../components/dashboard/TransactionChart'
import TransactionDetail from '../../components/transactions/TransactionDetail'
import ErrorMessage from '../../components/common/ErrorMessage'
import Spinner from '../../components/ui/Spinner'
import Button from '../../components/ui/Button'
import { useAuth } from '../../hooks/useAuth'
import { useWallets } from '../../hooks/useWallets'
import { useTransactions } from '../../hooks/useTransactions'
import { useCrypto } from '../../hooks/useCrypto'
import authApi from '../../api/auth'
import { getApiErrorMessage } from '../../utils/errors'
import { toast } from '../../hooks/useToast'
import type { Transaction } from '../../types'

const OverviewPage: React.FC = () => {
  const queryClient = useQueryClient()
  const { user } = useAuth()
  const walletsQuery = useWallets()
  const txQuery = useTransactions({ per_page: 20 })
  const { assets: cryptoAssetsQuery } = useCrypto()
  const [selectedTx, setSelectedTx] = useState<Transaction | null>(null)
  const [verifyingEmail, setVerifyingEmail] = useState(false)

  const wallets = walletsQuery.data ?? []
  const transactions = txQuery.data?.data ?? []
  const cryptoAssets = cryptoAssetsQuery.data ?? []

  const ngnWallet = wallets.find((w) => w.currency === 'NGN')
  const usdWallet = wallets.find((w) => w.currency === 'USD')
  const ngnBalance = Number(ngnWallet?.available_balance ?? 0) || 0
  const usdBalance = Number(usdWallet?.available_balance ?? 0) || 0

  const cryptoTotalUsd = useMemo(() => {
    const priceBySymbol = new Map(cryptoAssets.map((a) => [a.symbol, Number(a.current_price) || 0]))
    return wallets
      .filter((w) => ['BTC', 'ETH', 'USDT'].includes(w.currency))
      .reduce((sum, w) => {
        const price = w.currency === 'USDT' ? 1 : (priceBySymbol.get(w.currency) ?? 0)
        return sum + (Number(w.available_balance) || 0) * price
      }, 0)
  }, [wallets, cryptoAssets])

  const chartData = useMemo<ChartPoint[]>(() => {
    if (transactions.length === 0) return []
    const grouped = new Map<string, { inflow: number; outflow: number }>()
    for (const tx of transactions) {
      if (tx.currency !== 'NGN') continue
      const label = new Date(tx.created_at).toLocaleDateString('en-NG', { month: 'short', day: 'numeric' })
      const bucket = grouped.get(label) ?? { inflow: 0, outflow: 0 }
      const isCredit = tx.type === 'deposit' || tx.type === 'crypto_sell' || tx.type === 'referral'
      const amt = Number(tx.amount) || 0
      if (isCredit) bucket.inflow += amt
      else bucket.outflow += amt
      grouped.set(label, bucket)
    }
    return Array.from(grouped.entries()).map(([date, vals]) => ({ date, ...vals }))
  }, [transactions])

  const isEmailUnverified = user !== undefined && user.email_verified === false
  const isUnverified = user !== undefined && user.kyc_status !== 'verified'

  const handleVerifyEmail = async () => {
    setVerifyingEmail(true)
    try {
      const res = await authApi.resendVerification()
      queryClient.invalidateQueries({ queryKey: ['auth', 'me'] })
      toast.success('Email Verification', res.data.message || 'Verification email sent.')
    } catch (err) {
      toast.error('Verification Failed', getApiErrorMessage(err, 'Unable to verify email right now.'))
    } finally {
      setVerifyingEmail(false)
    }
  }

  return (
    <div className="space-y-6">
      {/* Welcome Header */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl sm:text-3xl font-extrabold text-brand-primary tracking-tight">
            Welcome back{user?.first_name ? `, ${user.first_name}` : ''}
          </h1>
          <p className="text-sm text-slate-500 mt-1">
            Here&apos;s your live financial snapshot across wallets, crypto, and recent activity.
          </p>
        </div>
        <div className="flex gap-3">
          <Link to="/dashboard/wallets" state={{ action: 'fund' }}>
            <Button size="sm">Fund Wallet</Button>
          </Link>
          <Link to="/dashboard/crypto">
            <Button size="sm" variant="secondary">
              Trade Crypto
            </Button>
          </Link>
        </div>
      </div>

      {/* Email Verification Banner */}
      {isEmailUnverified && (
        <div className="bg-emerald-50 border border-emerald-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div className="flex items-start gap-3">
            <div className="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center flex-shrink-0">
              <Mail size={20} />
            </div>
            <div>
              <h3 className="text-sm font-bold text-brand-primary">Verify Your Email Address</h3>
              <p className="text-xs text-slate-600 mt-0.5">
                Confirm your email ({user?.email}) to activate wallet funding, transfers, bills, and crypto trading.
              </p>
            </div>
          </div>
          <Button size="sm" loading={verifyingEmail} onClick={handleVerifyEmail} className="flex-shrink-0">
            Verify Email
          </Button>
        </div>
      )}

      {/* KYC Status Banner */}
      {isUnverified && (
        <div className="bg-amber-50 border border-amber-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div className="flex items-start gap-3">
            <div className="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center flex-shrink-0">
              <ShieldAlert size={20} />
            </div>
            <div>
              <h3 className="text-sm font-bold text-amber-900">
                Complete Your KYC Verification (Tier {user.kyc_level})
              </h3>
              <p className="text-xs text-amber-800 mt-0.5">
                Verify your BVN/NIN and upload a valid government ID to unlock ₦5,000,000 daily transfer limits and instant USDT withdrawals.
              </p>
            </div>
          </div>
          <Link to="/dashboard/settings" state={{ tab: 'kyc' }} className="flex-shrink-0">
            <Button size="sm" rightIcon={<ArrowRight size={14} />}>
              Verify Now
            </Button>
          </Link>
        </div>
      )}

      {/* Balance Cards */}
      {walletsQuery.isLoading ? (
        <div className="bg-white rounded-xl shadow-lg p-12 flex flex-col items-center justify-center gap-3">
          <Spinner size="lg" />
          <p className="text-sm text-slate-500">Loading your live ledger balances...</p>
        </div>
      ) : walletsQuery.isError ? (
        <ErrorMessage
          title="Unable to Load Wallet Balances"
          message="We could not retrieve your authoritative ledger balances from SharpKash servers."
          onRetry={() => walletsQuery.refetch()}
        />
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
          <BalanceCard
            title="NGN Wallet"
            subtitle="Primary Settlement Account"
            balance={ngnBalance}
            currency="NGN"
            variant="navy"
            icon={<Wallet size={20} />}
          />
          <BalanceCard
            title="USD Wallet"
            subtitle="Global Dollar Account"
            balance={usdBalance}
            currency="USD"
            variant="emerald"
            icon={<DollarSign size={20} />}
          />
          <BalanceCard
            title="Crypto Portfolio"
            subtitle="BTC • ETH • USDT"
            balance={cryptoTotalUsd}
            currency="USD"
            variant="slate"
            icon={<Bitcoin size={20} />}
          />
        </div>
      )}

      {/* 12 Quick Actions */}
      <QuickActions />

      {/* 30-day Chart & Recent Transactions */}
      <TransactionChart data={chartData} isLoading={txQuery.isLoading} />

      {txQuery.isError ? (
        <ErrorMessage
          title="Unable to Load Recent Transactions"
          message="Could not fetch recent account activity."
          onRetry={() => txQuery.refetch()}
        />
      ) : (
        <RecentTransactions
          transactions={transactions}
          isLoading={txQuery.isLoading}
          onSelect={setSelectedTx}
        />
      )}

      <TransactionDetail transaction={selectedTx} onClose={() => setSelectedTx(null)} />
    </div>
  )
}

export default OverviewPage
