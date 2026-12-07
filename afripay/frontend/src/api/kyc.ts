import apiClient from './client'
import type { ApiResponse, KycDocument, User } from '../types'

export const kycApi = {
  getStatus: () =>
    apiClient.get<ApiResponse<{ level: number; status: string; documents: KycDocument[] }>>('/kyc/status'),

  submitTier1: (payload: { bvn?: string; nin?: string; date_of_birth?: string; address?: string }) =>
    apiClient.post<ApiResponse<{ status: string }>>('/kyc/submit', payload),

  uploadDocument: (formData: FormData) =>
    apiClient.post<ApiResponse<KycDocument>>('/kyc/documents', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    }),

  updateProfile: (payload: Partial<Pick<User, 'first_name' | 'last_name' | 'phone'>>) =>
    apiClient.put<ApiResponse<User>>('/profile', payload),

  enable2FA: () =>
    apiClient.post<ApiResponse<{ secret: string; qr_url: string }>>('/auth/2fa/enable'),

  updateNotificationPreferences: (prefs: Record<string, boolean>) =>
    apiClient.put<ApiResponse<null>>('/profile/notifications', prefs),
}

export default kycApi
