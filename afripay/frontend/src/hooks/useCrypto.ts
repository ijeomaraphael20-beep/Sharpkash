import { useQuery } from '@tanstack/react-query'
import cryptoApi from '../api/crypto'

export function useCrypto() {
  const assets = useQuery({
    queryKey: ['crypto', 'assets'],
    queryFn: async () => {
      const res = await cryptoApi.getAssets()
      return res.data.data
    },
    staleTime: 1000 * 30,
    refetchInterval: 1000 * 60,
  })

  const rates = useQuery({
    queryKey: ['crypto', 'rates'],
    queryFn: async () => {
      const res = await cryptoApi.getRates()
      return res.data.data
    },
    staleTime: 1000 * 30,
    refetchInterval: 1000 * 60,
  })

  return { assets, rates }
}

export default useCrypto
