import React from 'react'
import { Plane, Clock } from 'lucide-react'
import Button from '../ui/Button'
import Badge from '../ui/Badge'
import { formatCurrency } from '../../utils/format'
import type { Flight } from '../../types'

interface FlightResultCardProps {
  flight: Flight
  onSelect: (flight: Flight) => void
}

const FlightResultCard: React.FC<FlightResultCardProps> = ({ flight, onSelect }) => {
  return (
    <div className="bg-white rounded-xl shadow-lg p-5 border border-slate-100 hover:border-brand-accent/40 transition-all duration-200 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
      {/* Airline */}
      <div className="flex items-center gap-3.5 min-w-[180px]">
        <div className="w-12 h-12 rounded-xl bg-brand-primary text-brand-accent font-extrabold text-sm flex items-center justify-center">
          {flight.airline_code}
        </div>
        <div>
          <p className="font-bold text-brand-primary">{flight.airline}</p>
          <p className="text-xs text-slate-500">
            {flight.flight_number} • <span className="capitalize">{flight.cabin_class}</span>
          </p>
        </div>
      </div>

      {/* Route & Timing */}
      <div className="flex items-center gap-4 flex-1 justify-center">
        <div className="text-center">
          <p className="text-xl font-extrabold text-brand-primary">{flight.departure_time}</p>
          <p className="text-xs font-semibold text-slate-500">{flight.origin}</p>
        </div>

        <div className="flex-1 max-w-[180px] flex flex-col items-center">
          <span className="text-[11px] text-slate-400 flex items-center gap-1 mb-1">
            <Clock size={12} /> {flight.duration}
          </span>
          <div className="w-full flex items-center gap-1">
            <div className="h-[2px] flex-1 bg-slate-200" />
            <Plane size={15} className="text-brand-accent" />
            <div className="h-[2px] flex-1 bg-slate-200" />
          </div>
          <span className="text-[11px] font-medium text-emerald-600 mt-1">
            {flight.stops === 0 ? 'Non-stop' : `${flight.stops} stop${flight.stops > 1 ? 's' : ''}`}
          </span>
        </div>

        <div className="text-center">
          <p className="text-xl font-extrabold text-brand-primary">{flight.arrival_time}</p>
          <p className="text-xs font-semibold text-slate-500">{flight.destination}</p>
        </div>
      </div>

      {/* Price & CTA */}
      <div className="flex lg:flex-col items-center lg:items-end justify-between gap-2 pt-3 lg:pt-0 border-t lg:border-t-0 border-slate-100">
        <div className="text-left lg:text-right">
          <p className="text-2xl font-extrabold text-brand-primary">
            {formatCurrency(flight.price, flight.currency)}
          </p>
          <Badge variant={flight.available_seats <= 5 ? 'warning' : 'success'} size="sm">
            {flight.available_seats} seats left
          </Badge>
        </div>
        <Button size="sm" onClick={() => onSelect(flight)}>
          Select Flight
        </Button>
      </div>
    </div>
  )
}

export default FlightResultCard
