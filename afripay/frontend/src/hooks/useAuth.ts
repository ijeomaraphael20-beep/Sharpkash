import { useState, useEffect, useCallback } from 'react'
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query'
import authApi from '../api/auth'
import type { User } from '../types'
import type { LoginPayload, RegisterPayload } from '../api/auth'

export function useAuth() {
  const queryClient = useQueryClient()
  const [token, setToken] = useState<string | null>(() => localStorage.getItem('afripay_token'))

  const { data: user, isLoading } = useQuery({
    queryKey: ['auth', 'me'],
    queryFn: async () => {
      const res = await authApi.me()
      return res.data.data
    },
    enabled: !!token,
    retry: false,
    staleTime: 1000 * 60 * 10,
  })

  const loginMutation = useMutation({
    mutationFn: (payload: LoginPayload) => authApi.login(payload),
    onSuccess: (res) => {
      const { token: newToken, user: newUser } = res.data.data
      localStorage.setItem('afripay_token', newToken)
      localStorage.setItem('afripay_user', JSON.stringify(newUser))
      setToken(newToken)
      queryClient.setQueryData(['auth', 'me'], newUser)
    },
  })

  const registerMutation = useMutation({
    mutationFn: (payload: RegisterPayload) => authApi.register(payload),
    onSuccess: (res) => {
      const { token: newToken, user: newUser } = res.data.data
      localStorage.setItem('afripay_token', newToken)
      localStorage.setItem('afripay_user', JSON.stringify(newUser))
      setToken(newToken)
      queryClient.setQueryData(['auth', 'me'], newUser)
    },
  })

  const logout = useCallback(async () => {
    try {
      await authApi.logout()
    } catch {}
    localStorage.removeItem('afripay_token')
    localStorage.removeItem('afripay_user')
    setToken(null)
    queryClient.clear()
    window.location.href = '/login'
  }, [queryClient])

  return {
    user: user as User | undefined,
    token,
    isAuthenticated: !!token && !!user,
    isLoading: !!token && isLoading,
    login: loginMutation.mutateAsync,
    register: registerMutation.mutateAsync,
    logout,
    loginError: loginMutation.error,
    registerError: registerMutation.error,
    isLoggingIn: loginMutation.isPending,
    isRegistering: registerMutation.isPending,
  }
}

export default useAuth
