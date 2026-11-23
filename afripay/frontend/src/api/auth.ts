import apiClient from './client'
import type { ApiResponse, User } from '../types'

export interface LoginPayload {
  email?: string
  phone?: string
  password: string
}

export interface RegisterPayload {
  first_name: string
  last_name: string
  email: string
  phone: string
  password: string
  password_confirmation: string
  country: string
  referral_code?: string
  terms_agreed: boolean
}

export interface AuthResponse {
  user: User
  token: string
  token_type: string
}

export const authApi = {
  login: (payload: LoginPayload) =>
    apiClient.post<ApiResponse<AuthResponse>>('/auth/login', payload),

  register: (payload: RegisterPayload) =>
    apiClient.post<ApiResponse<AuthResponse>>('/auth/register', payload),

  logout: () =>
    apiClient.post<ApiResponse<null>>('/auth/logout'),

  me: () =>
    apiClient.get<ApiResponse<User>>('/auth/me'),

  forgotPassword: (email: string) =>
    apiClient.post<ApiResponse<null>>('/auth/forgot-password', { email }),

  resetPassword: (payload: { token: string; email: string; password: string; password_confirmation: string }) =>
    apiClient.post<ApiResponse<null>>('/auth/reset-password', payload),

  verifyEmail: (id: string, hash: string) =>
    apiClient.get<ApiResponse<null>>(`/auth/verify-email/${id}/${hash}`),

  resendVerification: () =>
    apiClient.post<ApiResponse<null>>('/auth/resend-verification'),

  changePassword: (payload: { current_password: string; password: string; password_confirmation: string }) =>
    apiClient.post<ApiResponse<null>>('/auth/change-password', payload),
}

export default authApi
