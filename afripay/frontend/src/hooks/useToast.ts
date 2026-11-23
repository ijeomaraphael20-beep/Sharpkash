import { useState, useCallback } from 'react'

export interface Toast {
  id: string
  type: 'success' | 'error' | 'info' | 'warning'
  title: string
  message?: string
  duration?: number
}

let toastListeners: ((toasts: Toast[]) => void)[] = []
let currentToasts: Toast[] = []

function notify(toast: Omit<Toast, 'id'>) {
  const newToast: Toast = { ...toast, id: Math.random().toString(36).slice(2) }
  currentToasts = [...currentToasts, newToast]
  toastListeners.forEach((l) => l(currentToasts))

  setTimeout(() => {
    currentToasts = currentToasts.filter((t) => t.id !== newToast.id)
    toastListeners.forEach((l) => l(currentToasts))
  }, toast.duration ?? 4000)
}

export const toast = {
  success: (title: string, message?: string) => notify({ type: 'success', title, message }),
  error: (title: string, message?: string) => notify({ type: 'error', title, message }),
  info: (title: string, message?: string) => notify({ type: 'info', title, message }),
  warning: (title: string, message?: string) => notify({ type: 'warning', title, message }),
}

export function useToast() {
  const [toasts, setToasts] = useState<Toast[]>(currentToasts)

  const subscribe = useCallback((listener: (toasts: Toast[]) => void) => {
    toastListeners.push(listener)
    return () => {
      toastListeners = toastListeners.filter((l) => l !== listener)
    }
  }, [])

  const dismiss = useCallback((id: string) => {
    currentToasts = currentToasts.filter((t) => t.id !== id)
    toastListeners.forEach((l) => l(currentToasts))
  }, [])

  return { toasts, subscribe, dismiss, toast }
}

export default useToast
