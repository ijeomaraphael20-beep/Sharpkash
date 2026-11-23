import React from 'react'
import { clsx } from 'clsx'

type SpinnerSize = 'xs' | 'sm' | 'md' | 'lg'
type SpinnerColor = 'white' | 'dark' | 'accent'

interface SpinnerProps {
  size?: SpinnerSize
  color?: SpinnerColor
  className?: string
}

const sizeClasses: Record<SpinnerSize, string> = {
  xs: 'w-3 h-3 border',
  sm: 'w-4 h-4 border-2',
  md: 'w-6 h-6 border-2',
  lg: 'w-8 h-8 border-2',
}

const colorClasses: Record<SpinnerColor, string> = {
  white: 'border-white/30 border-t-white',
  dark: 'border-gray-200 border-t-brand-primary',
  accent: 'border-emerald-200 border-t-brand-accent',
}

const Spinner: React.FC<SpinnerProps> = ({ size = 'md', color = 'accent', className }) => {
  return (
    <div
      className={clsx(
        'rounded-full animate-spin flex-shrink-0',
        sizeClasses[size],
        colorClasses[color],
        className
      )}
    />
  )
}

export default Spinner
