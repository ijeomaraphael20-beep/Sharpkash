import React from 'react'
import { useQuery } from '@tanstack/react-query'
import { Users, CheckCircle, Clock, Gift, Share2 } from 'lucide-react'
import PageHeader from '../../components/common/PageHeader'
import CopyButton from '../../components/common/CopyButton'
import EmptyState from '../../components/common/EmptyState'
import ErrorMessage from '../../components/common/ErrorMessage'
import Spinner from '../../components/ui/Spinner'
import Button from '../../components/ui/Button'
import Badge from '../../components/ui/Badge'
import { useAuth } from '../../hooks/useAuth'
import referralsApi from '../../api/referrals'
import { formatCurrency, formatDate } from '../../utils/format'
import { toast } from '../../hooks/useToast'

const ReferralsPage: React.FC = () => {
  const { user } = useAuth()
  const referralsQuery = useQuery({
    queryKey: ['referrals'],
    queryFn: async () => {
      const res = await referralsApi.getOverview()
      return res.data.data
    },
  })

  const stats = referralsQuery.data
  const code = stats?.referral_code ?? user?.referral_code ?? ''
  const referralLink = stats?.referral_link ?? (code ? `${window.location.origin}/register?ref=${code}` : '')
  const referrals = stats?.referrals ?? []

  const handleShare = async () => {
    if (!referralLink) {
      toast.warning('Unavailable', 'Your referral link is still loading.')
      return
    }
    try {
      if (navigator.share) {
        await navigator.share({
          title: 'Join SharpKash — Banking Without Borders',
          text: `Use my SharpKash referral code ${code} and earn rewards after your first transaction!`,
          url: referralLink,
        })
      } else {
        await navigator.clipboard.writeText(referralLink)
        toast.success('Referral Link Copied', 'Share it with friends via WhatsApp, SMS, or email!')
      }
    } catch {
      toast.error('Share Cancelled', 'Could not share or copy referral link.')
    }
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Referrals & Rewards"
        subtitle="Invite friends to SharpKash and earn cash rewards for every verified signup"
      />

      <div className="gradient-bg text-white rounded-2xl shadow-xl p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div className="space-y-2 max-w-xl">
          <span className="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-emerald-300">
            <Gift size={15} /> Earn Unlimited Rewards
          </span>
          <h2 className="text-2xl font-extrabold">Invite Friends, Earn Together</h2>
          <p className="text-sm text-slate-300">
            Share your personal invite link. When your friend verifies KYC and completes a qualifying transaction, both of you receive an instant wallet credit.
          </p>
        </div>

        <div className="w-full lg:w-auto lg:min-w-[380px] space-y-3">
          <div className="flex items-center gap-2 bg-white/10 border border-white/20 rounded-xl p-2.5">
            <span className="font-mono text-xs sm:text-sm truncate flex-1 px-2">
              {referralLink || 'Loading referral link...'}
            </span>
            {referralLink && <CopyButton text={referralLink} successMessage="Referral link copied!" />}
          </div>
          <div className="flex items-center justify-between gap-3">
            <span className="text-xs text-slate-300">
              Code: <strong className="font-mono text-emerald-300">{code || '—'}</strong>
            </span>
            <Button size="sm" leftIcon={<Share2 size={14} />} onClick={handleShare} disabled={!referralLink}>
              Share Invite
            </Button>
          </div>
        </div>
      </div>

      {referralsQuery.isLoading ? (
        <div className="bg-white rounded-xl shadow-lg p-10 flex justify-center"><Spinner size="lg" /></div>
      ) : referralsQuery.isError ? (
        <ErrorMessage title="Unable to Load Referrals" message="Could not retrieve your referral statistics and history." onRetry={() => referralsQuery.refetch()} />
      ) : (
        <>
          <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
            {[
              { label: 'Total Referrals', value: String(stats?.total_referrals ?? 0), icon: <Users size={20} />, color: 'bg-blue-50 text-blue-600' },
              { label: 'Successful', value: String(stats?.successful_referrals ?? 0), icon: <CheckCircle size={20} />, color: 'bg-emerald-50 text-emerald-600' },
              { label: 'Pending', value: String(stats?.pending_referrals ?? 0), icon: <Clock size={20} />, color: 'bg-amber-50 text-amber-600' },
              { label: 'Total Earned', value: formatCurrency(stats?.total_earned ?? 0, stats?.currency ?? 'NGN'), icon: <Gift size={20} />, color: 'bg-purple-50 text-purple-600' },
            ].map((stat) => (
              <div key={stat.label} className="bg-white rounded-xl shadow-lg p-5 flex items-center gap-4">
                <div className={`w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0 ${stat.color}`}>{stat.icon}</div>
                <div>
                  <p className="text-xs text-slate-500">{stat.label}</p>
                  <p className="text-xl font-extrabold text-brand-primary">{stat.value}</p>
                </div>
              </div>
            ))}
          </div>

          <div className="bg-white rounded-xl shadow-lg p-6">
            <h2 className="text-base font-bold text-brand-primary mb-4">Referral History</h2>
            {referrals.length === 0 ? (
              <EmptyState title="No referrals yet" description="Share your referral link above to start earning bonuses." className="py-8" />
            ) : (
              <div className="overflow-x-auto">
                <table className="w-full text-sm">
                  <thead>
                    <tr className="border-b border-slate-100 text-left text-xs uppercase text-slate-400">
                      <th className="py-2.5 pr-4">Invited User</th>
                      <th className="py-2.5 pr-4">Date Joined</th>
                      <th className="py-2.5 pr-4">Reward</th>
                      <th className="py-2.5 text-right">Status</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-50">
                    {referrals.map((ref) => (
                      <tr key={ref.id} className="hover:bg-slate-50">
                        <td className="py-3 pr-4 font-semibold text-brand-primary">{ref.referred_user}</td>
                        <td className="py-3 pr-4 text-xs text-slate-500">{formatDate(ref.created_at, false)}</td>
                        <td className="py-3 pr-4 font-bold text-emerald-600">{formatCurrency(ref.reward, stats?.currency ?? 'NGN')}</td>
                        <td className="py-3 text-right">
                          <Badge variant={ref.status === 'successful' ? 'success' : 'pending'} dot>
                            {ref.status === 'successful' ? 'Credited' : 'Pending KYC'}
                          </Badge>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </div>
        </>
      )}

      <div className="bg-white rounded-xl shadow-lg p-6">
        <h2 className="text-base font-bold text-brand-primary mb-4">How Referrals Work</h2>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
          {[
            { step: '1', title: 'Share Your Link', desc: 'Send your personal link or referral code to friends and colleagues across Africa.' },
            { step: '2', title: 'They Sign Up & Verify', desc: 'Your friend creates an SharpKash account and completes Tier 1 KYC verification.' },
            { step: '3', title: 'Instant Cash Payout', desc: 'Once they complete a qualifying transaction, your reward credits automatically into your NGN wallet.' },
          ].map((item) => (
            <div key={item.step} className="p-4 rounded-xl bg-brand-light border border-slate-100">
              <span className="w-7 h-7 rounded-full bg-brand-accent text-white text-xs font-bold inline-flex items-center justify-center mb-2">{item.step}</span>
              <h3 className="font-bold text-sm text-brand-primary">{item.title}</h3>
              <p className="text-xs text-slate-600 mt-1">{item.desc}</p>
            </div>
          ))}
        </div>
      </div>
    </div>
  )
}

export default ReferralsPage
