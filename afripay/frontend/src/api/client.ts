import axios, { AxiosError, InternalAxiosRequestConfig } from 'axios'
import { config } from '../config/api'
import { toast } from '../hooks/useToast'

const apiClient = axios.create({
  baseURL: config.apiUrl,
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
  timeout: 30000,
})

// Generate an idempotency key for state-changing requests
const generateIdempotencyKey = (): string => {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return crypto.randomUUID()
  }
  return `idem-${Date.now()}-${Math.random().toString(36).slice(2, 12)}`
}

// Request interceptor — attach auth token and idempotency key
apiClient.interceptors.request.use(
  (cfg: InternalAxiosRequestConfig) => {
    const token = localStorage.getItem('afripay_token')
    if (token && cfg.headers) {
      cfg.headers.Authorization = `Bearer ${token}`
    }
    const method = cfg.method?.toUpperCase()
    if (
      cfg.headers &&
      (method === 'POST' || method === 'PUT' || method === 'PATCH') &&
      !cfg.headers['X-Idempotency-Key']
    ) {
      cfg.headers['X-Idempotency-Key'] = generateIdempotencyKey()
    }
    return cfg
  },
  (error) => Promise.reject(error)
)

// Response interceptor — handle errors globally with toast notifications
apiClient.interceptors.response.use(
  (response) => response,
  (error: AxiosError<{ message?: string; errors?: Record<string, string[]> }>) => {
    const status = error.response?.status
    const message = error.response?.data?.message || 'Unable to reach SharpKash servers. Please try again.'

    if (status === 401) {
      localStorage.removeItem('afripay_token')
      localStorage.removeItem('afripay_user')
      if (window.location.pathname !== '/login') {
        toast.error('Session Expired', 'Please sign in again to continue.')
        window.location.href = '/login'
      }
    } else if (status === 403) {
      toast.error('Access Denied', message)
    } else if (status === 422) {
      const firstError = error.response?.data?.errors
        ? Object.values(error.response.data.errors)[0]?.[0]
        : message
      toast.error('Validation Error', firstError || message)
    } else if (status && status >= 500) {
      toast.error('Server Error', message)
    }

    return Promise.reject(error)
  }
)

export default apiClient
