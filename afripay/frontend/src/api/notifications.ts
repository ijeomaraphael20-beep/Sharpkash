import apiClient from './client'
import type { ApiResponse, Notification, PaginatedResponse } from '../types'

export const notificationsApi = {
  getAll: (params?: { page?: number; unread?: boolean }) =>
    apiClient.get<ApiResponse<PaginatedResponse<Notification>>>('/notifications', { params }),

  markRead: (id: string) =>
    apiClient.post<ApiResponse<null>>(`/notifications/${id}/read`),

  markAllRead: () =>
    apiClient.post<ApiResponse<null>>('/notifications/read-all'),

  getUnreadCount: () =>
    apiClient.get<ApiResponse<{ count: number }>>('/notifications/unread-count'),
}

export default notificationsApi
