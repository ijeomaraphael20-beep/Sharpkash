import { useQuery } from '@tanstack/react-query'
import walletsApi from '../api/wallets'

export function useWallets() {
  return useQuery({
    queryKey: ['wallets'],
    queryFn: async () => {
      const res = await walletsApi.getWallets()
      return res.data.data
    },
    staleTime: 1000 * 60 * 2,
  })
}

export function useTransactions(params?: Parameters<typeof walletsApi.getTransactions>[0]) {
  return useQuery({
    queryKey: ['transactions', params],
    queryFn: async () => {
      const res = await walletsApi.getTransactions(params)
      return res.data.data
    },
    staleTime: 1000 * 30,
  })
}

export default useWallets
