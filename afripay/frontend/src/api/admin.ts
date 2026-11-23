import apiClient from './client'
import type { ApiResponse, User, Transaction, CryptoOrder, FlightBooking, KycDocument, PaginatedResponse } from '../types'

export interface AdminDashboardStats {
  total_users: number
  active_users: number
  total_transactions: number
  total_volume: number
  pending_kyc: number
  total_revenue: number
  new_users_today: number
  transactions_today: number
  volume_series?: { month: string; volume: number; revenue: number }[]
  vertical_breakdown?: { name: string; value: number }[]
}

export interface AdminKycItem {
  id: string
  user: User
  requested_tier: number
  status: 'pending' | 'approved' | 'rejected'
  documents: KycDocument[]
  created_at: string
}

export const adminApi = {
  getDashboardStats: () =>
    apiClient.get<ApiResponse<AdminDashboardStats>>('/admin/dashboard'),

  getUsers: (params?: { page?: number; search?: string; kyc_status?: string; status?: string; role?: string }) =>
    apiClient.get<ApiResponse<PaginatedResponse<User>>>('/admin/users', { params }),

  getUser: (id: string) =>
    apiClient.get<ApiResponse<User>>(`/admin/users/${id}`),

  suspendUser: (id: string, reason: string) =>
    apiClient.post<ApiResponse<null>>(`/admin/users/${id}/suspend`, { reason }),

  activateUser: (id: string) =>
    apiClient.post<ApiResponse<null>>(`/admin/users/${id}/activate`),

  getKycQueue: (params?: { page?: number; status?: string }) =>
    apiClient.get<ApiResponse<PaginatedResponse<AdminKycItem>>>('/admin/kyc', { params }),

  approveKyc: (userId: string) =>
    apiClient.post<ApiResponse<null>>(`/admin/kyc/${userId}/approve`),

  rejectKyc: (userId: string, reason: string) =>
    apiClient.post<ApiResponse<null>>(`/admin/kyc/${userId}/reject`, { reason }),

  getTransactions: (params?: { page?: number; search?: string; type?: string; status?: string; date_from?: string; date_to?: string }) =>
    apiClient.get<ApiResponse<PaginatedResponse<Transaction>>>('/admin/transactions', { params }),

  getSettings: () =>
    apiClient.get<ApiResponse<Record<string, unknown>>>('/admin/settings'),

  updateSettings: (settings: Record<string, unknown>) =>
    apiClient.post<ApiResponse<null>>('/admin/settings', settings),

  getCryptoOrders: (params?: { page?: number; type?: string; status?: string }) =>
    apiClient.get<ApiResponse<PaginatedResponse<CryptoOrder>>>('/admin/crypto/orders', { params }),

  updateCryptoOrderStatus: (orderId: string, status: 'completed' | 'failed') =>
    apiClient.post<ApiResponse<CryptoOrder>>(`/admin/crypto/orders/${orderId}/${status === 'completed' ? 'approve' : 'reject'}`),

  getFlightBookings: (params?: { page?: number; status?: string }) =>
    apiClient.get<ApiResponse<PaginatedResponse<FlightBooking>>>('/admin/flights/bookings', { params }),

  updateFlightBookingStatus: (bookingId: string, status: 'confirmed' | 'cancelled') =>
    apiClient.post<ApiResponse<FlightBooking>>(`/admin/flights/bookings/${bookingId}/${status === 'confirmed' ? 'confirm' : 'cancel'}`),
}

export default adminApi
