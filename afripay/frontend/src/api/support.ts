import apiClient from './client'
import type { ApiResponse, PaginatedResponse, SupportTicket } from '../types'

export const supportApi = {
  getTickets: () =>
    apiClient.get<ApiResponse<SupportTicket[] | PaginatedResponse<SupportTicket>>>('/support/tickets'),

  createTicket: (formData: FormData) =>
    apiClient.post<ApiResponse<SupportTicket>>('/support/tickets', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    }),

  replyTicket: (ticketId: string, message: string) =>
    apiClient.post<ApiResponse<SupportTicket>>(`/support/tickets/${ticketId}/messages`, { message }),

  closeTicket: (ticketId: string) =>
    apiClient.post<ApiResponse<null>>(`/support/tickets/${ticketId}/close`),
}

export default supportApi
