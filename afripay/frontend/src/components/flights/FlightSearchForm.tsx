import React, { useState } from 'react'
import { Search, ArrowLeftRight } from 'lucide-react'
import Button from '../ui/Button'
import Input from '../ui/Input'
import Select from '../ui/Select'
import type { FlightSearchParams } from '../../api/flights'

const AIRPORTS = [
  { value: 'LOS', label: 'Lagos (LOS) — Murtala Muhammed Intl' },
  { value: 'ABV', label: 'Abuja (ABV) — Nnamdi Azikiwe Intl' },
  { value: 'ACC', label: 'Accra (ACC) — Kotoka Intl' },
  { value: 'NBO', label: 'Nairobi (NBO) — Jomo Kenyatta Intl' },
  { value: 'JNB', label: 'Johannesburg (JNB) — O.R. Tambo Intl' },
  { value: 'LHR', label: 'London (LHR) — Heathrow' },
  { value: 'DXB', label: 'Dubai (DXB) — Dubai Intl' },
  { value: 'JFK', label: 'New York (JFK) — John F. Kennedy' },
]

interface FlightSearchFormProps {
  onSearch: (params: FlightSearchParams) => void
  loading?: boolean
}

const FlightSearchForm: React.FC<FlightSearchFormProps> = ({ onSearch, loading = false }) => {
  const [tripType, setTripType] = useState<'one_way' | 'round_trip'>('round_trip')
  const [origin, setOrigin] = useState('LOS')
  const [destination, setDestination] = useState('LHR')
  const [departureDate, setDepartureDate] = useState(() => {
    const d = new Date(Date.now() + 7 * 86400000)
    return d.toISOString().split('T')[0]
  })
  const [returnDate, setReturnDate] = useState(() => {
    const d = new Date(Date.now() + 14 * 86400000)
    return d.toISOString().split('T')[0]
  })
  const [adults, setAdults] = useState(1)
  const [children, setChildren] = useState(0)
  const [infants, setInfants] = useState(0)
  const [cabinClass, setCabinClass] = useState<'economy' | 'business' | 'first'>('economy')

  const swapAirports = () => {
    setOrigin(destination)
    setDestination(origin)
  }

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault()
    onSearch({
      origin,
      destination,
      departure_date: departureDate,
      return_date: tripType === 'round_trip' ? returnDate : undefined,
      adults,
      children,
      infants,
      cabin_class: cabinClass,
      trip_type: tripType,
    })
  }

  return (
    <form onSubmit={handleSubmit} className="bg-white rounded-xl shadow-lg p-6 space-y-5">
      {/* Trip Type Toggle */}
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="inline-flex bg-slate-100 rounded-xl p-1">
          {(['round_trip', 'one_way'] as const).map((type) => (
            <button
              key={type}
              type="button"
              onClick={() => setTripType(type)}
              className={`px-4 py-2 rounded-lg text-sm font-semibold transition-all ${
                tripType === type
                  ? 'bg-brand-primary text-white shadow'
                  : 'text-slate-600 hover:text-brand-primary'
              }`}
            >
              {type === 'round_trip' ? 'Round Trip' : 'One Way'}
            </button>
          ))}
        </div>

        <div className="w-44">
          <Select
            value={cabinClass}
            onChange={(e) => setCabinClass(e.target.value as 'economy' | 'business' | 'first')}
            options={[
              { value: 'economy', label: 'Economy Class' },
              { value: 'business', label: 'Business Class' },
              { value: 'first', label: 'First Class' },
            ]}
          />
        </div>
      </div>

      {/* Origin & Destination */}
      <div className="grid grid-cols-1 md:grid-cols-11 gap-3 items-end">
        <div className="md:col-span-5">
          <Select
            label="From (Origin)"
            value={origin}
            onChange={(e) => setOrigin(e.target.value)}
            options={AIRPORTS}
          />
        </div>
        <div className="md:col-span-1 flex justify-center pb-1">
          <button
            type="button"
            onClick={swapAirports}
            className="p-3 rounded-xl bg-slate-100 hover:bg-brand-accent hover:text-white text-brand-primary transition-colors"
            title="Swap airports"
          >
            <ArrowLeftRight size={18} />
          </button>
        </div>
        <div className="md:col-span-5">
          <Select
            label="To (Destination)"
            value={destination}
            onChange={(e) => setDestination(e.target.value)}
            options={AIRPORTS}
          />
        </div>
      </div>

      {/* Dates & Passengers */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <Input
          label="Departure Date"
          type="date"
          value={departureDate}
          onChange={(e) => setDepartureDate(e.target.value)}
          required
        />
        {tripType === 'round_trip' && (
          <Input
            label="Return Date"
            type="date"
            value={returnDate}
            min={departureDate}
            onChange={(e) => setReturnDate(e.target.value)}
            required
          />
        )}
        <Input
          label="Adults (12+)"
          type="number"
          min={1}
          max={9}
          value={adults}
          onChange={(e) => setAdults(Math.max(1, Number(e.target.value)))}
        />
        <Input
          label="Children (2-11)"
          type="number"
          min={0}
          max={6}
          value={children}
          onChange={(e) => setChildren(Math.max(0, Number(e.target.value)))}
        />
        <Input
          label="Infants (<2)"
          type="number"
          min={0}
          max={4}
          value={infants}
          onChange={(e) => setInfants(Math.max(0, Number(e.target.value)))}
        />
      </div>

      <div className="flex justify-end">
        <Button type="submit" size="lg" loading={loading} leftIcon={<Search size={18} />}>
          Search Flights
        </Button>
      </div>
    </form>
  )
}

export default FlightSearchForm
