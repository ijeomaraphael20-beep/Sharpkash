import apiClient from './client'
import type { ApiResponse, Referral } from '../types'

export interface ReferralStats {
  referral_code: string
  referral_link: string
  total_referrals: number
  successful_referrals: number
  pending_referrals: number
  total_earned: number
  currency: string
  referrals: Referral[]
}

export const referralsApi = {
  getOverview: () =>
    apiClient.get<ApiResponse<ReferralStats>>('/referrals'),

  claimRewards: () =>
    apiClient.post<ApiResponse<{ claimed: number }>>('/referrals/claim'),
}

export default referralsApi
