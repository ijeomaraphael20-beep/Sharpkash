import React, { useState, useEffect } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Save } from 'lucide-react'
import PageHeader from '../../components/common/PageHeader'
import ErrorMessage from '../../components/common/ErrorMessage'
import Input from '../../components/ui/Input'
import Button from '../../components/ui/Button'
import Alert from '../../components/ui/Alert'
import Spinner from '../../components/ui/Spinner'
import adminApi from '../../api/admin'
import { getApiErrorMessage } from '../../utils/errors'
import { toast } from '../../hooks/useToast'

const AdminSettingsPage: React.FC = () => {
  const queryClient = useQueryClient()
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [cfg, setCfg] = useState({
    ngn_withdrawal_fee: '50',
    crypto_fee_percent: '0.5',
    usdt_trc20_fee: '1.0',
    airtime_cashback_percent: '2.0',
    tier1_daily_limit: '500000',
    tier2_daily_limit: '5000000',
    referral_reward_ngn: '2500',
    sandbox_mode: true,
    maintenance_mode: false,
  })

  const settingsQuery = useQuery({
    queryKey: ['admin', 'settings'],
    queryFn: async () => {
      const res = await adminApi.getSettings()
      return res.data.data
    },
  })

  useEffect(() => {
    if (settingsQuery.data) {
      const remote = settingsQuery.data
      setCfg((prev) => ({
        ngn_withdrawal_fee: String(remote.ngn_withdrawal_fee ?? prev.ngn_withdrawal_fee),
        crypto_fee_percent: String(remote.crypto_fee_percent ?? prev.crypto_fee_percent),
        usdt_trc20_fee: String(remote.usdt_trc20_fee ?? prev.usdt_trc20_fee),
        airtime_cashback_percent: String(remote.airtime_cashback_percent ?? prev.airtime_cashback_percent),
        tier1_daily_limit: String(remote.tier1_daily_limit ?? prev.tier1_daily_limit),
        tier2_daily_limit: String(remote.tier2_daily_limit ?? prev.tier2_daily_limit),
        referral_reward_ngn: String(remote.referral_reward_ngn ?? prev.referral_reward_ngn),
        sandbox_mode: Boolean(remote.sandbox_mode ?? prev.sandbox_mode),
        maintenance_mode: Boolean(remote.maintenance_mode ?? prev.maintenance_mode),
      }))
    }
  }, [settingsQuery.data])

  const handleSave = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    setSaving(true)
    try {
      await adminApi.updateSettings(cfg)
      queryClient.invalidateQueries({ queryKey: ['admin', 'settings'] })
      toast.success('Platform Settings Saved', 'Configuration propagated across all services.')
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Unable to persist platform settings.')
      setError(msg)
      toast.error('Save Failed', msg)
    } finally {
      setSaving(false)
    }
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Platform Configuration"
        subtitle="Configure transaction fees, KYC tier limits, cashback rates, and runtime switches"
      />

      {settingsQuery.isLoading ? (
        <div className="bg-white rounded-xl shadow-lg p-12 flex justify-center"><Spinner size="lg" /></div>
      ) : settingsQuery.isError ? (
        <ErrorMessage title="Settings Unavailable" message="Could not load current platform settings." onRetry={() => settingsQuery.refetch()} />
      ) : (
        <form onSubmit={handleSave} className="bg-white rounded-xl shadow-lg p-6 space-y-6 max-w-3xl">
          {error && <Alert variant="error" message={error} onClose={() => setError(null)} />}

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <Input label="NGN Bank Withdrawal Fee (₦)" type="number" value={cfg.ngn_withdrawal_fee} onChange={(e) => setCfg({ ...cfg, ngn_withdrawal_fee: e.target.value })} />
            <Input label="Crypto Trading Fee (%)" type="number" step="0.1" value={cfg.crypto_fee_percent} onChange={(e) => setCfg({ ...cfg, crypto_fee_percent: e.target.value })} />
            <Input label="USDT TRC20 Withdrawal Fee (USDT)" type="number" step="0.1" value={cfg.usdt_trc20_fee} onChange={(e) => setCfg({ ...cfg, usdt_trc20_fee: e.target.value })} />
            <Input label="Airtime/Data Cashback (%)" type="number" step="0.1" value={cfg.airtime_cashback_percent} onChange={(e) => setCfg({ ...cfg, airtime_cashback_percent: e.target.value })} />
            <Input label="KYC Tier 1 Daily Limit (₦)" type="number" value={cfg.tier1_daily_limit} onChange={(e) => setCfg({ ...cfg, tier1_daily_limit: e.target.value })} />
            <Input label="KYC Tier 2 Daily Limit (₦)" type="number" value={cfg.tier2_daily_limit} onChange={(e) => setCfg({ ...cfg, tier2_daily_limit: e.target.value })} />
            <Input label="Referral Reward Bonus (₦)" type="number" value={cfg.referral_reward_ngn} onChange={(e) => setCfg({ ...cfg, referral_reward_ngn: e.target.value })} />
          </div>

          <div className="space-y-3 pt-2 border-t border-slate-100">
            <label className="flex items-center justify-between p-4 rounded-xl bg-slate-50 cursor-pointer">
              <div>
                <p className="font-semibold text-sm text-brand-primary">Provider Sandbox Mode</p>
                <p className="text-xs text-slate-500">Route payment, VTU, crypto, and flight calls to sandbox adapters</p>
              </div>
              <input
                type="checkbox"
                checked={cfg.sandbox_mode}
                onChange={(e) => setCfg({ ...cfg, sandbox_mode: e.target.checked })}
                className="w-5 h-5 rounded text-brand-accent focus:ring-brand-accent"
              />
            </label>

            <label className="flex items-center justify-between p-4 rounded-xl bg-slate-50 cursor-pointer">
              <div>
                <p className="font-semibold text-sm text-brand-primary">Platform Maintenance Mode</p>
                <p className="text-xs text-slate-500">Temporarily pause external customer transactions during upgrades</p>
              </div>
              <input
                type="checkbox"
                checked={cfg.maintenance_mode}
                onChange={(e) => setCfg({ ...cfg, maintenance_mode: e.target.checked })}
                className="w-5 h-5 rounded text-red-500 focus:ring-red-500"
              />
            </label>
          </div>

          <Button type="submit" size="lg" loading={saving} leftIcon={<Save size={17} />}>
            Save Configuration
          </Button>
        </form>
      )}
    </div>
  )
}

export default AdminSettingsPage
