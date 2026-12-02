const API_BASE_URL = import.meta.env.VITE_API_URL || 'http://localhost:8000/api/v1'

export const config = {
  apiUrl: API_BASE_URL,
  appName: 'SharpKash',
  appTagline: 'Banking Without Borders',
}

export default config
