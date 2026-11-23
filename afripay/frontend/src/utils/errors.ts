import { AxiosError } from 'axios'

interface ApiErrorPayload {
  message?: string
  errors?: Record<string, string[]>
}

export function getApiErrorMessage(
  err: unknown,
  fallback = 'Request failed. Please try again.'
): string {
  const axiosErr = err as AxiosError<ApiErrorPayload> | undefined
  const data = axiosErr?.response?.data

  if (data?.errors) {
    const firstFieldErrors = Object.values(data.errors)[0]
    if (firstFieldErrors && firstFieldErrors.length > 0) {
      return firstFieldErrors[0]
    }
  }

  if (data?.message) {
    return data.message
  }

  if (err instanceof Error && err.message) {
    return err.message
  }

  return fallback
}
