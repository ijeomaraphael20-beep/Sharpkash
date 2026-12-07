// Core types for SharpKash

export interface User {
  id: string
  email: string
  phone: string
  first_name: string
  last_name: string
  username: string
  avatar?: string
  kyc_level: 0 | 1 | 2 | 3
  kyc_status: 'unverified' | 'pending' | 'verified' | 'rejected'
  role: 'customer' | 'admin' | 'super_admin'
  referral_code: string
  is_active: boolean
  email_verified?: boolean
  email_verified_at?: string
  created_at: string
}

export interface Wallet {
  id: string
  currency: string
  balance: number
  locked_balance: number
  available_balance: number
  account_number?: string
  is_active: boolean
}

export interface Transaction {
  id: string
  reference: string
  type: 'deposit' | 'withdrawal' | 'transfer' | 'crypto_buy' | 'crypto_sell' | 'airtime' | 'data' | 'bill' | 'flight' | 'fee' | 'referral'
  description: string
  amount: number
  fee: number
  currency: string
  status: 'pending' | 'processing' | 'completed' | 'failed' | 'reversed' | 'cancelled'
  metadata?: Record<string, unknown>
  created_at: string
  updated_at: string
}

export interface CryptoAsset {
  id: string
  symbol: string
  name: string
  current_price: number
  price_change_24h: number
  price_change_percentage_24h: number
  market_cap?: number
  icon?: string
}

export interface CryptoOrder {
  id: string
  type: 'buy' | 'sell'
  asset: string
  amount: number
  price: number
  total: number
  fee: number
  status: 'pending' | 'processing' | 'completed' | 'failed'
  created_at: string
}

export interface Flight {
  id: string
  airline: string
  airline_code: string
  flight_number: string
  origin: string
  destination: string
  departure_time: string
  arrival_time: string
  duration: string
  cabin_class: 'economy' | 'business' | 'first'
  price: number
  currency: string
  available_seats: number
  stops: number
}

export interface FlightBooking {
  id: string
  booking_reference: string
  flight_id: string
  passenger_details: Passenger[]
  total_price: number
  status: 'pending' | 'confirmed' | 'cancelled'
  created_at: string
}

export interface Passenger {
  type: 'adult' | 'child' | 'infant'
  first_name: string
  last_name: string
  date_of_birth: string
  passport_number?: string
  nationality?: string
}

export interface AirtimePurchase {
  id: string
  network: string
  phone: string
  amount: number
  status: 'pending' | 'successful' | 'failed'
  created_at: string
}

export interface DataPackage {
  id: string
  network: string
  size: string
  validity: string
  price: number
  code: string
}

export interface BillPayment {
  id: string
  category: 'electricity' | 'cable_tv' | 'internet'
  provider: string
  account_number: string
  amount: number
  status: 'pending' | 'successful' | 'failed'
  token?: string
  created_at: string
}

export interface Notification {
  id: string
  title: string
  message: string
  type: 'info' | 'success' | 'warning' | 'error'
  read: boolean
  created_at: string
}

export interface KycDocument {
  id: string
  type: 'passport' | 'national_id' | 'drivers_license' | 'utility_bill' | 'bank_statement'
  status: 'pending' | 'approved' | 'rejected'
  rejection_reason?: string
  created_at: string
}

export interface SupportTicket {
  id: string
  subject: string
  category: string
  status: 'open' | 'in_progress' | 'resolved' | 'closed'
  priority: 'low' | 'medium' | 'high'
  messages: TicketMessage[]
  created_at: string
}

export interface TicketMessage {
  id: string | number
  sender?: 'user' | 'support' | { id?: string | number; first_name?: string; last_name?: string; is_admin?: boolean }
  sender_id?: string | number
  message: string
  created_at: string
}

export interface BankAccount {
  id: string
  bank_name: string
  account_number: string
  account_name: string
  is_default: boolean
}

export interface Referral {
  id: string
  referred_user: string
  status: 'pending' | 'successful'
  reward: number
  created_at: string
}

export interface ApiResponse<T> {
  data: T
  message: string
  status: boolean
}

export interface PaginatedResponse<T> {
  data: T[]
  current_page: number
  last_page: number
  per_page: number
  total: number
}

export interface AuthState {
  user: User | null
  token: string | null
  isAuthenticated: boolean
  isLoading: boolean
}
