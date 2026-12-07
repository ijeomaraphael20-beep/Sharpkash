import React from 'react'
import {
  ResponsiveContainer,
  AreaChart,
  Area,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
} from 'recharts'
import EmptyState from '../common/EmptyState'
import Spinner from '../ui/Spinner'

export interface ChartPoint {
  date: string
  inflow: number
  outflow: number
}

interface TransactionChartProps {
  data?: ChartPoint[]
  isLoading?: boolean
  title?: string
  subtitle?: string
}

const TransactionChart: React.FC<TransactionChartProps> = ({
  data = [],
  isLoading = false,
  title = '30-Day Cash Flow',
  subtitle = 'Inflows vs Outflows (NGN)',
}) => {
  return (
    <div className="bg-white rounded-xl shadow-lg p-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-5">
        <div>
          <h2 className="text-base font-bold text-brand-primary">{title}</h2>
          <p className="text-xs text-slate-500">{subtitle}</p>
        </div>
        <div className="flex items-center gap-4 text-xs font-medium">
          <span className="flex items-center gap-1.5 text-emerald-600">
            <span className="w-2.5 h-2.5 rounded-full bg-brand-accent" />
            Inflow
          </span>
          <span className="flex items-center gap-1.5 text-brand-secondary">
            <span className="w-2.5 h-2.5 rounded-full bg-brand-secondary" />
            Outflow
          </span>
        </div>
      </div>

      {isLoading ? (
        <div className="h-72 flex items-center justify-center">
          <Spinner size="lg" />
        </div>
      ) : data.length === 0 ? (
        <EmptyState
          title="No cash flow data yet"
          description="Your 30-day inflow and outflow chart will appear once transactions settle on your ledger."
          className="py-10"
        />
      ) : (
        <div className="h-72 w-full">
          <ResponsiveContainer width="100%" height="100%">
            <AreaChart data={data} margin={{ top: 10, right: 10, left: 0, bottom: 0 }}>
              <defs>
                <linearGradient id="inflowGrad" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="5%" stopColor="#8FA882" stopOpacity={0.42} />
                  <stop offset="95%" stopColor="#8FA882" stopOpacity={0.03} />
                </linearGradient>
                <linearGradient id="outflowGrad" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="5%" stopColor="#1F2D21" stopOpacity={0.22} />
                  <stop offset="95%" stopColor="#1F2D21" stopOpacity={0.02} />
                </linearGradient>
              </defs>
              <CartesianGrid strokeDasharray="3 3" stroke="#E2DED0" />
              <XAxis dataKey="date" tick={{ fontSize: 12, fill: '#5E6C5E' }} axisLine={false} tickLine={false} />
              <YAxis
                tick={{ fontSize: 12, fill: '#5E6C5E' }}
                axisLine={false}
                tickLine={false}
                tickFormatter={(v) => `₦${(Number(v) / 1000).toFixed(0)}k`}
              />
              <Tooltip
                contentStyle={{
                  backgroundColor: '#1F2D21',
                  border: 'none',
                  borderRadius: '12px',
                  color: '#FAF8F2',
                  fontSize: '12px',
                }}
                formatter={(value: unknown) => [`₦${Number(value).toLocaleString()}`, '']}
              />
              <Area
                type="monotone"
                dataKey="inflow"
                name="Inflow"
                stroke="#8FA882"
                strokeWidth={2.5}
                fill="url(#inflowGrad)"
              />
              <Area
                type="monotone"
                dataKey="outflow"
                name="Outflow"
                stroke="#1F2D21"
                strokeWidth={2}
                fill="url(#outflowGrad)"
              />
            </AreaChart>
          </ResponsiveContainer>
        </div>
      )}
    </div>
  )
}

export default TransactionChart
