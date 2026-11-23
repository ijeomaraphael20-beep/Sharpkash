import React, { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { QrCode, AlertTriangle } from 'lucide-react'
import CopyButton from '../common/CopyButton'
import Select from '../ui/Select'
import Spinner from '../ui/Spinner'
import ErrorMessage from '../common/ErrorMessage'
import cryptoApi from '../../api/crypto'

const NETWORK_INFO: Record<string, { confirmations: number; minDeposit: string }> = {
  TRC20: { confirmations: 20, minDeposit: '10 USDT' },
  ERC20: { confirmations: 12, minDeposit: '25 USDT' },
  BEP20: { confirmations: 15, minDeposit: '10 USDT' },
}

const UsdtDepositForm: React.FC = () => {
  const [network, setNetwork] = useState<'TRC20' | 'ERC20' | 'BEP20'>('TRC20')
  const details = NETWORK_INFO[network]

  const { data, isLoading, isError, refetch } = useQuery({
    queryKey: ['crypto', 'deposit-address', 'USDT', network],
    queryFn: async () => {
      const res = await cryptoApi.getDepositAddress('USDT', network)
      return res.data.data
    },
    staleTime: 1000 * 60 * 5,
  })

  return (
    <div className="space-y-5">
      <Select
        label="Select Blockchain Network"
        value={network}
        onChange={(e) => setNetwork(e.target.value as 'TRC20' | 'ERC20' | 'BEP20')}
        options={[
          { value: 'TRC20', label: 'TRON (TRC20) — Low Fee (~1 USDT)' },
          { value: 'ERC20', label: 'Ethereum (ERC20)' },
          { value: 'BEP20', label: 'BNB Smart Chain (BEP20)' },
        ]}
      />

      {isLoading ? (
        <div className="flex flex-col items-center justify-center py-10 gap-3">
          <Spinner size="lg" />
          <p className="text-xs text-slate-500">Fetching your custody deposit address...</p>
        </div>
      ) : isError || !data?.address ? (
        <ErrorMessage
          title="Deposit Address Unavailable"
          message="Could not retrieve your USDT deposit address from custody. Never send funds to an unverified address."
          onRetry={() => refetch()}
        />
      ) : (
        <>
          <div className="flex flex-col items-center justify-center p-6 bg-slate-50 border border-dashed border-slate-300 rounded-xl">
            <div className="w-40 h-40 bg-white rounded-2xl shadow-md border border-slate-100 flex flex-col items-center justify-center p-4">
              <QrCode size={96} className="text-brand-primary" />
              <span className="text-[10px] font-bold text-brand-accent mt-1 uppercase tracking-wider">
                USDT • {network}
              </span>
            </div>
            <p className="text-xs text-slate-500 mt-3 text-center">
              Scan QR code with your external wallet to deposit USDT ({network})
            </p>
          </div>

          <div>
            <label className="block text-xs font-semibold text-slate-500 uppercase mb-1.5">
              Your {network} Deposit Address
            </label>
            <div className="flex items-center justify-between gap-2 bg-slate-50 border border-slate-200 rounded-xl p-3">
              <span className="font-mono text-xs sm:text-sm text-brand-primary break-all">
                {data.address}
              </span>
              <CopyButton text={data.address} successMessage={`${network} deposit address copied`} />
            </div>
            {data.memo && (
              <p className="text-xs text-slate-500 mt-1.5">
                Memo / Tag: <strong className="font-mono">{data.memo}</strong>
              </p>
            )}
          </div>
        </>
      )}

      <div className="grid grid-cols-2 gap-3 text-xs">
        <div className="p-3 bg-slate-50 rounded-lg">
          <p className="text-slate-500">Minimum Deposit</p>
          <p className="font-bold text-brand-primary mt-0.5">{details.minDeposit}</p>
        </div>
        <div className="p-3 bg-slate-50 rounded-lg">
          <p className="text-slate-500">Confirmations Required</p>
          <p className="font-bold text-brand-primary mt-0.5">{details.confirmations} blocks</p>
        </div>
      </div>

      <div className="flex items-start gap-2.5 p-3.5 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-800">
        <AlertTriangle size={16} className="text-amber-500 flex-shrink-0 mt-0.5" />
        <p>
          Send only <strong>USDT ({network})</strong> to this address. Sending any other token or using a different network may result in permanent loss of funds.
        </p>
      </div>
    </div>
  )
}

export default UsdtDepositForm
