import apiClient from './client'
import type { ApiResponse, Wallet, Transaction, PaginatedResponse, BankAccount } from '../types'

export const walletsApi = {
  getWallets: () =>
    apiClient.get<ApiResponse<Wallet[]>>('/wallets'),

  getWallet: (currency: string) =>
    apiClient.get<ApiResponse<Wallet>>(`/wallets/${currency}`),

  fund: (payload: { currency: string; amount: number; payment_method: string }) =>
    apiClient.post<ApiResponse<{ payment_link?: string; reference: string }>>('/wallets/fund', payload),

  withdraw: (payload: {
    currency: string
    amount: number
    bank_account_id?: string
    bank_code?: string
    bank_name?: string
    account_number?: string
    account_name?: string
    pin?: string
  }) =>
    apiClient.post<ApiResponse<Transaction>>('/wallets/withdraw', payload),

  transfer: (payload: { from_currency: string; to_currency: string; amount: number; recipient?: string }) =>
    apiClient.post<ApiResponse<Transaction>>('/wallets/transfer', payload),

  getTransactions: (params?: { page?: number; per_page?: number; currency?: string; type?: string; status?: string; date_from?: string; date_to?: string; search?: string }) =>
    apiClient.get<ApiResponse<PaginatedResponse<Transaction>>>('/transactions', { params }),

  getTransaction: (reference: string) =>
    apiClient.get<ApiResponse<Transaction>>(`/transactions/${reference}`),

  exportStatement: (params: { currency?: string; date_from: string; date_to: string }) =>
    apiClient.get('/wallets/statement', { params, responseType: 'blob' }),

  getBankAccounts: () =>
    apiClient.get<ApiResponse<BankAccount[]>>('/bank-accounts'),

  addBankAccount: (payload: { bank_name: string; account_number: string; account_name: string }) =>
    apiClient.post<ApiResponse<BankAccount>>('/bank-accounts', payload),

  deleteBankAccount: (id: string) =>
    apiClient.delete<ApiResponse<null>>(`/bank-accounts/${id}`),
}

export default walletsApi
