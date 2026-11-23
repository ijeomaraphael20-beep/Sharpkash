import apiClient from './client'
import type { ApiResponse, CryptoAsset, CryptoOrder, PaginatedResponse } from '../types'

export const cryptoApi = {
  getAssets: () =>
    apiClient.get<ApiResponse<CryptoAsset[]>>('/crypto/assets'),

  getRates: () =>
    apiClient.get<ApiResponse<Record<string, number>>>('/crypto/rates'),

  buy: (payload: { asset: string; amount: number; currency: string }) =>
    apiClient.post<ApiResponse<CryptoOrder>>('/crypto/buy', payload),

  sell: (payload: { asset: string; amount: number; currency: string }) =>
    apiClient.post<ApiResponse<CryptoOrder>>('/crypto/sell', payload),

  getDepositAddress: (asset: string, network: string) =>
    apiClient.get<ApiResponse<{ address: string; network: string; memo?: string }>>(`/crypto/deposit-address`, { params: { asset, network } }),

  withdraw: (payload: { asset: string; amount: number; address: string; network: string }) =>
    apiClient.post<ApiResponse<CryptoOrder>>('/crypto/withdraw', payload),

  getOrders: (params?: { page?: number; type?: string; status?: string }) =>
    apiClient.get<ApiResponse<PaginatedResponse<CryptoOrder>>>('/crypto/orders', { params }),
}

export default cryptoApi
