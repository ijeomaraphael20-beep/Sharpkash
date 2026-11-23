import React, { useState, useEffect } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Smartphone, CheckCircle } from 'lucide-react'
import PageHeader from '../../components/common/PageHeader'
import NetworkSelector from '../../components/airtime/NetworkSelector'
import DataBundleCard from '../../components/data/DataBundleCard'
import EmptyState from '../../components/common/EmptyState'
import ErrorMessage from '../../components/common/ErrorMessage'
import Input from '../../components/ui/Input'
import Button from '../../components/ui/Button'
import Modal from '../../components/ui/Modal'
import Alert from '../../components/ui/Alert'
import Spinner from '../../components/ui/Spinner'
import TransactionStatus from '../../components/transactions/TransactionStatus'
import { dataApi } from '../../api/airtime'
import { detectNigerianNetwork, formatCurrency, formatDate, type TelecomNetwork } from '../../utils/format'
import { getApiErrorMessage } from '../../utils/errors'
import { toast } from '../../hooks/useToast'
import type { DataPackage } from '../../types'

const DataPage: React.FC = () => {
  const queryClient = useQueryClient()
  const [network, setNetwork] = useState<TelecomNetwork>('mtn')
  const [autoDetected, setAutoDetected] = useState(false)
  const [phone, setPhone] = useState('')
  const [selectedBundle, setSelectedBundle] = useState<DataPackage | null>(null)
  const [confirmOpen, setConfirmOpen] = useState(false)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState<string | null>(null)

  const packagesQuery = useQuery({
    queryKey: ['data', 'packages', network],
    queryFn: async () => {
      const res = await dataApi.getPackages(network)
      return res.data.data
    },
  })

  const historyQuery = useQuery({
    queryKey: ['data', 'history'],
    queryFn: async () => {
      const res = await dataApi.getHistory({ page: 1 })
      return res.data.data
    },
  })

  const bundles = packagesQuery.data ?? []
  const history = historyQuery.data?.data ?? []

  useEffect(() => {
    setSelectedBundle(bundles[0] ?? null)
  }, [network, packagesQuery.data])

  const handlePhoneChange = (val: string) => {
    setPhone(val)
    const detected = detectNigerianNetwork(val)
    if (detected) {
      setNetwork(detected)
      setAutoDetected(true)
    } else {
      setAutoDetected(false)
    }
  }

  const handleConfirmPurchase = async () => {
    if (!selectedBundle) return
    setLoading(true)
    setError(null)
    try {
      const res = await dataApi.purchaseData({
        network,
        phone: phone.trim(),
        package_id: selectedBundle.id,
      })
      queryClient.invalidateQueries({ queryKey: ['wallets'] })
      queryClient.invalidateQueries({ queryKey: ['transactions'] })
      queryClient.invalidateQueries({ queryKey: ['data', 'history'] })
      toast.success(
        'Data Purchase Submitted',
        res.data.message || `${selectedBundle.size} ${selectedBundle.network} (${res.data.data.status}) for ${phone}.`
      )
      setConfirmOpen(false)
      setPhone('')
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Data bundle purchase failed.')
      setError(msg)
      toast.error('Purchase Failed', msg)
      setConfirmOpen(false)
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Buy Data Bundles"
        subtitle="High-speed SME & direct data plans across MTN, Airtel, Glo, and 9mobile"
      />

      <div className="bg-white rounded-xl shadow-lg p-6 space-y-6">
        {error && <Alert variant="error" message={error} onClose={() => setError(null)} />}

        <NetworkSelector
          selected={network}
          onSelect={(n) => {
            setNetwork(n)
            setAutoDetected(false)
          }}
          autoDetected={autoDetected}
        />

        <div className="max-w-md">
          <Input
            label="Recipient Phone Number"
            type="tel"
            leftIcon={<Smartphone size={18} />}
            value={phone}
            onChange={(e) => handlePhoneChange(e.target.value)}
            placeholder="0803 123 4567"
            required
          />
        </div>

        <div>
          <h3 className="text-sm font-bold text-brand-primary mb-3">
            Select {network.toUpperCase()} Data Bundle
          </h3>
          {packagesQuery.isLoading ? (
            <div className="py-10 flex justify-center">
              <Spinner size="md" />
            </div>
          ) : packagesQuery.isError ? (
            <ErrorMessage
              title="Bundles Unavailable"
              message={`Could not load ${network.toUpperCase()} data bundles from provider.`}
              onRetry={() => packagesQuery.refetch()}
            />
          ) : bundles.length === 0 ? (
            <EmptyState
              title="No Bundles Available"
              description={`No active data plans returned for ${network.toUpperCase()}.`}
              className="py-8"
            />
          ) : (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
              {bundles.map((bundle) => (
                <DataBundleCard
                  key={bundle.id}
                  bundle={bundle}
                  selected={selectedBundle?.id === bundle.id}
                  onSelect={setSelectedBundle}
                />
              ))}
            </div>
          )}
        </div>

        <div className="flex justify-end">
          <Button
            size="lg"
            disabled={!selectedBundle}
            onClick={() => {
              setError(null)
              if (phone.replace(/\D/g, '').length < 10) {
                const msg = 'Enter a valid 11-digit phone number first.'
                setError(msg)
                toast.warning('Phone Required', msg)
                return
              }
              setConfirmOpen(true)
            }}
          >
            Continue{selectedBundle ? ` — ${formatCurrency(selectedBundle.price, 'NGN')}` : ''}
          </Button>
        </div>
      </div>

      {/* Data History */}
      <div className="bg-white rounded-xl shadow-lg p-6">
        <h2 className="text-base font-bold text-brand-primary mb-4">Recent Data Subscriptions</h2>
        {historyQuery.isLoading ? (
          <div className="py-10 flex justify-center">
            <Spinner size="md" />
          </div>
        ) : historyQuery.isError ? (
          <ErrorMessage
            title="History Unavailable"
            message="Could not fetch recent data subscriptions."
            onRetry={() => historyQuery.refetch()}
          />
        ) : history.length === 0 ? (
          <EmptyState
            title="No data purchases yet"
            description="Your purchased data plans will appear here."
            className="py-8"
          />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-slate-100 text-left text-xs uppercase text-slate-400">
                  <th className="py-2.5 pr-4">Date</th>
                  <th className="py-2.5 pr-4">Network</th>
                  <th className="py-2.5 pr-4">Phone</th>
                  <th className="py-2.5 pr-4">Amount</th>
                  <th className="py-2.5 text-right">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-50">
                {history.map((item) => (
                  <tr key={item.id} className="hover:bg-slate-50">
                    <td className="py-3 pr-4 text-xs text-slate-500">{formatDate(item.created_at)}</td>
                    <td className="py-3 pr-4 font-bold text-brand-primary uppercase">{item.network}</td>
                    <td className="py-3 pr-4 font-mono text-xs">{item.phone}</td>
                    <td className="py-3 pr-4 font-bold text-brand-primary">{formatCurrency(item.amount, 'NGN')}</td>
                    <td className="py-3 text-right">
                      <TransactionStatus status={item.status} />
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      <Modal isOpen={confirmOpen} onClose={() => setConfirmOpen(false)} title="Confirm Data Purchase" size="sm">
        {selectedBundle && (
          <div className="space-y-4">
            <div className="bg-slate-50 rounded-xl p-4 space-y-2 text-sm">
              <div className="flex justify-between">
                <span className="text-slate-500">Network</span>
                <span className="font-bold">{selectedBundle.network}</span>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500">Phone</span>
                <span className="font-semibold">{phone}</span>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500">Plan</span>
                <span className="font-semibold">{selectedBundle.size} • {selectedBundle.validity}</span>
              </div>
              <div className="flex justify-between pt-2 border-t border-slate-200 font-bold text-base">
                <span>Total</span>
                <span className="text-emerald-600">{formatCurrency(selectedBundle.price, 'NGN')}</span>
              </div>
            </div>
            <div className="flex gap-3">
              <Button variant="ghost" fullWidth onClick={() => setConfirmOpen(false)}>
                Cancel
              </Button>
              <Button fullWidth loading={loading} leftIcon={<CheckCircle size={16} />} onClick={handleConfirmPurchase}>
                Pay Now
              </Button>
            </div>
          </div>
        )}
      </Modal>
    </div>
  )
}

export default DataPage
