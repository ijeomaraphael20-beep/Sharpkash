import apiClient from './client'
import type { ApiResponse, AirtimePurchase, DataPackage, PaginatedResponse } from '../types'

export const airtimeApi = {
  getProviders: () =>
    apiClient.get<ApiResponse<{ id: string; name: string; logo?: string }[]>>('/airtime/providers'),

  purchaseAirtime: (payload: { network: string; phone: string; amount: number }) =>
    apiClient.post<ApiResponse<AirtimePurchase>>('/airtime/purchase', payload),

  getHistory: (params?: { page?: number }) =>
    apiClient.get<ApiResponse<PaginatedResponse<AirtimePurchase>>>('/airtime/history', { params }),
}

export const dataApi = {
  getProviders: () =>
    apiClient.get<ApiResponse<{ id: string; name: string }[]>>('/data/providers'),

  getPackages: (network: string) =>
    apiClient.get<ApiResponse<DataPackage[]>>('/data/packages', { params: { network } }),

  purchaseData: (payload: { network: string; phone: string; package_id: string }) =>
    apiClient.post<ApiResponse<{ id: string; status: string }>>('/data/purchase', payload),

  getHistory: (params?: { page?: number }) =>
    apiClient.get<ApiResponse<PaginatedResponse<AirtimePurchase>>>('/data/history', { params }),
}

export default airtimeApi
