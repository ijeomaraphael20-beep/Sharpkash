import { useQuery } from '@tanstack/react-query'
import walletsApi from '../api/wallets'

export interface TransactionQueryParams {
  page?: number
  per_page?: number
  currency?: string
  type?: string
  status?: string
  date_from?: string
  date_to?: string
  search?: string
}

export function useTransactions(params?: TransactionQueryParams) {
  return useQuery({
    queryKey: ['transactions', params],
    queryFn: async () => {
      const res = await walletsApi.getTransactions(params)
      return res.data.data
    },
    staleTime: 1000 * 30,
  })
}

export function useTransactionDetail(reference: string | null) {
  return useQuery({
    queryKey: ['transactions', 'detail', reference],
    queryFn: async () => {
      if (!reference) return null
      const res = await walletsApi.getTransaction(reference)
      return res.data.data
    },
    enabled: !!reference,
  })
}

export default useTransactions
