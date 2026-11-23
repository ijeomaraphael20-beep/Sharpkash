import { describe, it, expect } from 'vitest'
import { formatCurrency, detectNigerianNetwork, formatRelativeTime } from '../utils/format'

describe('format utilities', () => {
  it('formats Nigerian Naira and USD fiat currencies accurately', () => {
    expect(formatCurrency(15000, 'NGN')).toBe('₦15,000.00')
    expect(formatCurrency(250.5, 'USD')).toBe('$250.50')
    expect(formatCurrency(1000, 'GHS')).toBe('₵1,000.00')
    expect(formatCurrency(500, 'KES')).toBe('KSh 500.00')
  })

  it('formats crypto assets with appropriate decimal precision', () => {
    expect(formatCurrency(0.054321, 'BTC')).toBe('0.054321 BTC')
    expect(formatCurrency(1.25, 'ETH')).toBe('1.250000 ETH')
    expect(formatCurrency(1250.75, 'USDT')).toBe('1,250.75 USDT')
  })

  it('handles non-finite numbers safely without NaN output', () => {
    expect(formatCurrency(Number.NaN, 'NGN')).toBe('₦0.00')
    expect(formatCurrency(Number.POSITIVE_INFINITY, 'USD')).toBe('$0.00')
  })

  it('auto-detects Nigerian telecom networks from local and +234 phone prefixes', () => {
    expect(detectNigerianNetwork('08031234567')).toBe('mtn')
    expect(detectNigerianNetwork('+2348061234567')).toBe('mtn')
    expect(detectNigerianNetwork('08021234567')).toBe('airtel')
    expect(detectNigerianNetwork('08051234567')).toBe('glo')
    expect(detectNigerianNetwork('08091234567')).toBe('9mobile')
    expect(detectNigerianNetwork('01234567890')).toBeNull()
    expect(detectNigerianNetwork('080')).toBeNull()
  })

  it('formats recent timestamps cleanly', () => {
    const justNow = new Date().toISOString()
    expect(formatRelativeTime(justNow)).toBe('Just now')

    const tenMinsAgo = new Date(Date.now() - 10 * 60_000).toISOString()
    expect(formatRelativeTime(tenMinsAgo)).toBe('10m ago')
  })
})
