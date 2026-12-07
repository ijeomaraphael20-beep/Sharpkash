export function formatCurrency(amount: number | string | null | undefined, currency = 'NGN'): string {
  const parsed = typeof amount === 'string' ? parseFloat(amount) : Number(amount)
  const safeAmount = Number.isFinite(parsed) ? parsed : 0
  if (currency === 'BTC' || currency === 'ETH') {
    return `${safeAmount.toFixed(6)} ${currency}`
  }
  if (currency === 'USDT') {
    return `${safeAmount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} USDT`
  }

  const symbolMap: Record<string, string> = {
    NGN: '₦',
    USD: '$',
    GHS: '₵',
    KES: 'KSh ',
    ZAR: 'R',
    GBP: '£',
    EUR: '€',
  }

  const symbol = symbolMap[currency] ?? `${currency} `
  return `${symbol}${safeAmount.toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })}`
}

export function formatDate(dateString: string, includeTime = true): string {
  if (!dateString) return '-'
  const date = new Date(dateString)
  if (Number.isNaN(date.getTime())) return dateString

  return date.toLocaleDateString('en-NG', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    ...(includeTime ? { hour: '2-digit', minute: '2-digit' } : {}),
  })
}

export function formatRelativeTime(dateString: string): string {
  const date = new Date(dateString)
  const diffMs = Date.now() - date.getTime()
  const diffMins = Math.floor(diffMs / 60000)
  if (diffMins < 1) return 'Just now'
  if (diffMins < 60) return `${diffMins}m ago`
  const diffHours = Math.floor(diffMins / 60)
  if (diffHours < 24) return `${diffHours}h ago`
  const diffDays = Math.floor(diffHours / 24)
  if (diffDays < 7) return `${diffDays}d ago`
  return formatDate(dateString, false)
}

export type TelecomNetwork = 'mtn' | 'airtel' | 'glo' | '9mobile'

const NETWORK_PREFIXES: Record<TelecomNetwork, string[]> = {
  mtn: [
    '0803', '0806', '0703', '0706', '0813', '0816', '0810', '0814',
    '0903', '0906', '0913', '0916', '0704',
  ],
  airtel: [
    '0802', '0808', '0708', '0812', '0701', '0902', '0901', '0904', '0907', '0912',
  ],
  glo: ['0805', '0807', '0705', '0815', '0811', '0905', '0915'],
  '9mobile': ['0809', '0818', '0817', '0909', '0908'],
}

export function detectNigerianNetwork(phone: string): TelecomNetwork | null {
  const cleaned = phone.replace(/\D/g, '')
  let normalized = cleaned
  if (normalized.startsWith('234') && normalized.length >= 7) {
    normalized = '0' + normalized.slice(3)
  }
  if (normalized.length < 4) return null
  const prefix = normalized.slice(0, 4)

  for (const [network, prefixes] of Object.entries(NETWORK_PREFIXES) as [TelecomNetwork, string[]][]) {
    if (prefixes.includes(prefix)) {
      return network
    }
  }
  return null
}

export function exportToCsv<T extends Record<string, unknown>>(
  filename: string,
  rows: T[],
  columns?: { key: keyof T; header: string }[]
): void {
  if (!rows.length) return
  const cols =
    columns ??
    Object.keys(rows[0]).map((key) => ({
      key: key as keyof T,
      header: key,
    }))

  const escapeCsv = (value: unknown) => {
    const str = String(value ?? '')
    if (/[",\n]/.test(str)) {
      return `"${str.replace(/"/g, '""')}"`
    }
    return str
  }

  const headerLine = cols.map((c) => escapeCsv(c.header)).join(',')
  const bodyLines = rows.map((row) => cols.map((c) => escapeCsv(row[c.key])).join(','))
  const csvContent = [headerLine, ...bodyLines].join('\n')

  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.setAttribute('download', filename)
  document.body.appendChild(link)
  link.click()
  document.body.removeChild(link)
  URL.revokeObjectURL(url)
}
