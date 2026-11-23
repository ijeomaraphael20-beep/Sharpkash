import apiClient from './client'
import type { ApiResponse, Flight, FlightBooking, Passenger, PaginatedResponse } from '../types'

export interface FlightSearchParams {
  origin: string
  destination: string
  departure_date: string
  return_date?: string
  adults: number
  children?: number
  infants?: number
  cabin_class: 'economy' | 'business' | 'first'
  trip_type: 'one_way' | 'round_trip'
}

export const flightsApi = {
  search: (params: FlightSearchParams) =>
    apiClient.post<ApiResponse<{ outbound: Flight[]; return?: Flight[] }>>('/flights/search', params),

  book: (payload: { flight_id: string; return_flight_id?: string; passengers: Passenger[] }) =>
    apiClient.post<ApiResponse<FlightBooking>>('/flights/book', payload),

  getBooking: (bookingReference: string) =>
    apiClient.get<ApiResponse<FlightBooking>>(`/flights/bookings/${bookingReference}`),

  getMyBookings: (params?: { page?: number; status?: string }) =>
    apiClient.get<ApiResponse<PaginatedResponse<FlightBooking>>>('/flights/bookings', { params }),

  cancelBooking: (bookingReference: string) =>
    apiClient.post<ApiResponse<null>>(`/flights/bookings/${bookingReference}/cancel`),

  getAirports: (query: string) =>
    apiClient.get<ApiResponse<{ code: string; name: string; city: string; country: string }[]>>('/flights/airports', { params: { q: query } }),
}

export default flightsApi
