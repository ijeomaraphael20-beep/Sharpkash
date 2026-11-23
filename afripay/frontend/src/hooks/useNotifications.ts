import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query'
import notificationsApi from '../api/notifications'

export function useNotifications() {
  const queryClient = useQueryClient()

  const { data, isLoading } = useQuery({
    queryKey: ['notifications'],
    queryFn: async () => {
      const res = await notificationsApi.getAll({ per_page: 20 } as never)
      return res.data.data
    },
    staleTime: 1000 * 60,
    refetchInterval: 1000 * 60 * 2,
  })

  const { data: unreadCount } = useQuery({
    queryKey: ['notifications', 'unread-count'],
    queryFn: async () => {
      const res = await notificationsApi.getUnreadCount()
      return res.data.data.count
    },
    staleTime: 1000 * 30,
    refetchInterval: 1000 * 60,
  })

  const markReadMutation = useMutation({
    mutationFn: (id: string) => notificationsApi.markRead(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['notifications'] })
    },
  })

  const markAllReadMutation = useMutation({
    mutationFn: () => notificationsApi.markAllRead(),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['notifications'] })
    },
  })

  return {
    notifications: data?.data ?? [],
    unreadCount: unreadCount ?? 0,
    isLoading,
    markRead: markReadMutation.mutateAsync,
    markAllRead: markAllReadMutation.mutateAsync,
  }
}

export default useNotifications
