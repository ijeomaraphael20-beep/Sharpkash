import apiClient from './client'
import type { ApiResponse, BillPayment, PaginatedResponse } from '../types'

export const billsApi = {
  getCategories: () =>
    apiClient.get<ApiResponse<{ id: string; name: string; type: string }[]>>('/bills/categories'),

  getProviders: (category: string) =>
    apiClient.get<ApiResponse<{ id: string; name: string; logo?: string }[]>>('/bills/providers', { params: { category } }),

  getPackages: (provider_id: string) =>
    apiClient.get<ApiResponse<{ id: string; name: string; price: number; code: string }[]>>('/bills/packages', { params: { provider_id } }),

  validateAccount: (payload: { provider_id: string; account_number: string; meter_type?: string }) =>
    apiClient.post<ApiResponse<{ name: string; address?: string }>>('/bills/validate', payload),

  payBill: (payload: { provider_id: string; account_number: string; amount?: number; package_id?: string; meter_type?: string }) =>
    apiClient.post<ApiResponse<BillPayment>>('/bills/pay', payload),

  getHistory: (params?: { page?: number; category?: string }) =>
    apiClient.get<ApiResponse<PaginatedResponse<BillPayment>>>('/bills/history', { params }),
}

export default billsApi
