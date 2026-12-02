import React from 'react'
import { useQuery } from '@tanstack/react-query'
import { Users, ArrowLeftRight, DollarSign, ShieldAlert, TrendingUp } from 'lucide-react'
import {
  ResponsiveContainer,
  BarChart,
  Bar,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  AreaChart,
  Area,
} from 'recharts'
import PageHeader from '../../components/common/PageHeader'
import EmptyState from '../../components/common/EmptyState'
import ErrorMessage from '../../components/common/ErrorMessage'
import Spinner from '../../components/ui/Spinner'
import Badge from '../../components/ui/Badge'
import adminApi from '../../api/admin'
import { formatCurrency } from '../../utils/format'

const AdminOverviewPage: React.FC = () => {
  const statsQuery = useQuery({
    queryKey: ['admin', 'dashboard'],
    queryFn: async () => {
      const res = await adminApi.getDashboardStats()
      return res.data.data
    },
  })

  const data = statsQuery.data
  const volumeSeries = data?.volume_series ?? []
  const verticalBreakdown = data?.vertical_breakdown ?? []

  return (
    <div className="space-y-6">
      <PageHeader
        title="Admin Operations Overview"
        subtitle="Real-time telemetry across SharpKash wallets, crypto desk, flights, and compliance"
        badge={<Badge variant="success" dot>Live</Badge>}
      />

      {statsQuery.isLoading ? (
        <div className="bg-white rounded-xl shadow-lg p-12 flex justify-center">
          <Spinner size="lg" />
        </div>
      ) : statsQuery.isError ? (
        <ErrorMessage
          title="Unable to Load Admin Metrics"
          message="Could not retrieve live operational statistics from the backend."
          onRetry={() => statsQuery.refetch()}
        />
      ) : (
        <>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            {[
              { label: 'Total Users', value: (data?.total_users ?? 0).toLocaleString(), delta: `+${data?.new_users_today ?? 0} today`, icon: <Users size={20} />, bg: 'bg-blue-50 text-blue-600' },
              { label: 'Total Volume', value: formatCurrency(data?.total_volume ?? 0, 'NGN'), delta: `Rev: ${formatCurrency(data?.total_revenue ?? 0, 'NGN')}`, icon: <DollarSign size={20} />, bg: 'bg-emerald-50 text-emerald-600' },
              { label: 'Transactions Today', value: (data?.transactions_today ?? 0).toLocaleString(), delta: `${(data?.total_transactions ?? 0).toLocaleString()} total`, icon: <ArrowLeftRight size={20} />, bg: 'bg-indigo-50 text-indigo-600' },
              { label: 'Pending KYC Reviews', value: String(data?.pending_kyc ?? 0), delta: 'Compliance queue', icon: <ShieldAlert size={20} />, bg: 'bg-amber-50 text-amber-600' },
            ].map((s) => (
              <div key={s.label} className="bg-white rounded-xl shadow-lg p-5">
                <div className="flex items-center justify-between">
                  <div className={`w-11 h-11 rounded-xl flex items-center justify-center ${s.bg}`}>{s.icon}</div>
                  <span className="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full">
                    <TrendingUp size={12} /> {s.delta}
                  </span>
                </div>
                <p className="text-2xl font-extrabold text-brand-primary mt-4">{s.value}</p>
                <p className="text-xs text-slate-500 mt-0.5">{s.label}</p>
              </div>
            ))}
          </div>

          <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div className="lg:col-span-7 bg-white rounded-xl shadow-lg p-6">
              <h2 className="text-base font-bold text-brand-primary">Transaction Volume Growth</h2>
              <p className="text-xs text-slate-500 mb-4">Rolling settlement volume from backend ledger</p>
              {volumeSeries.length === 0 ? (
                <EmptyState title="No volume history yet" description="Settled monthly volume will chart here automatically." className="py-10" />
              ) : (
                <div className="h-72">
                  <ResponsiveContainer width="100%" height="100%">
                    <AreaChart data={volumeSeries}>
                      <defs>
                        <linearGradient id="adminVol" x1="0" y1="0" x2="0" y2="1">
                          <stop offset="5%" stopColor="#10B981" stopOpacity={0.35} />
                          <stop offset="95%" stopColor="#10B981" stopOpacity={0.02} />
                        </linearGradient>
                      </defs>
                      <CartesianGrid strokeDasharray="3 3" stroke="#f1f5f9" />
                      <XAxis dataKey="month" tick={{ fontSize: 12, fill: '#64748b' }} axisLine={false} tickLine={false} />
                      <YAxis tick={{ fontSize: 12, fill: '#64748b' }} axisLine={false} tickLine={false} />
                      <Tooltip />
                      <Area type="monotone" dataKey="volume" stroke="#10B981" strokeWidth={2.5} fill="url(#adminVol)" />
                    </AreaChart>
                  </ResponsiveContainer>
                </div>
              )}
            </div>

            <div className="lg:col-span-5 bg-white rounded-xl shadow-lg p-6">
              <h2 className="text-base font-bold text-brand-primary">Volume by Product Vertical</h2>
              <p className="text-xs text-slate-500 mb-4">Distribution across SharpKash services</p>
              {verticalBreakdown.length === 0 ? (
                <EmptyState title="No vertical data yet" description="Product breakdown populates as users transact." className="py-10" />
              ) : (
                <div className="h-72">
                  <ResponsiveContainer width="100%" height="100%">
                    <BarChart data={verticalBreakdown}>
                      <CartesianGrid strokeDasharray="3 3" stroke="#f1f5f9" />
                      <XAxis dataKey="name" tick={{ fontSize: 12, fill: '#64748b' }} axisLine={false} tickLine={false} />
                      <YAxis tick={{ fontSize: 12, fill: '#64748b' }} axisLine={false} tickLine={false} />
                      <Tooltip />
                      <Bar dataKey="value" fill="#1E3A5F" radius={[8, 8, 0, 0]} />
                    </BarChart>
                  </ResponsiveContainer>
                </div>
              )}
            </div>
          </div>
        </>
      )}
    </div>
  )
}

export default AdminOverviewPage
