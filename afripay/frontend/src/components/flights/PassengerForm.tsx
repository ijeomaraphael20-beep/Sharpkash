import React from 'react'
import Input from '../ui/Input'
import Select from '../ui/Select'
import type { Passenger } from '../../types'

interface PassengerFormProps {
  passenger: Passenger
  index: number
  onChange: (index: number, updated: Passenger) => void
}

const PassengerForm: React.FC<PassengerFormProps> = ({ passenger, index, onChange }) => {
  const update = (field: keyof Passenger, value: string) => {
    onChange(index, { ...passenger, [field]: value })
  }

  return (
    <div className="bg-slate-50 border border-slate-200 rounded-xl p-5 space-y-4">
      <h4 className="text-sm font-bold text-brand-primary">
        Passenger {index + 1} ({passenger.type.toUpperCase()})
      </h4>
      <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <Input
          label="First Name (as on Passport)"
          value={passenger.first_name}
          onChange={(e) => update('first_name', e.target.value)}
          placeholder="e.g. Chinedu"
          required
        />
        <Input
          label="Last Name (as on Passport)"
          value={passenger.last_name}
          onChange={(e) => update('last_name', e.target.value)}
          placeholder="e.g. Okafor"
          required
        />
        <Input
          label="Date of Birth"
          type="date"
          value={passenger.date_of_birth}
          onChange={(e) => update('date_of_birth', e.target.value)}
          required
        />
        <Input
          label="Passport Number"
          value={passenger.passport_number ?? ''}
          onChange={(e) => update('passport_number', e.target.value)}
          placeholder="e.g. A12345678"
          required
        />
        <Select
          label="Nationality"
          value={passenger.nationality ?? 'NG'}
          onChange={(e) => update('nationality', e.target.value)}
          options={[
            { value: 'NG', label: 'Nigeria' },
            { value: 'GH', label: 'Ghana' },
            { value: 'KE', label: 'Kenya' },
            { value: 'ZA', label: 'South Africa' },
            { value: 'UG', label: 'Uganda' },
            { value: 'RW', label: 'Rwanda' },
            { value: 'GB', label: 'United Kingdom' },
            { value: 'US', label: 'United States' },
          ]}
        />
      </div>
    </div>
  )
}

export default PassengerForm
