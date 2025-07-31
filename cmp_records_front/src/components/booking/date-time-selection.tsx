"use client"

import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select"
import { Clock } from "lucide-react"

interface DateTimeSelectionProps {
  selectedDate: string
  selectedTime: string
  selectedDuration: string
  timeSlots: string[]
  onDateChange: (date: string) => void
  onTimeChange: (time: string) => void
  calculateEndTime: (startTime: string, duration: string) => string
}

export function DateTimeSelection({
  selectedDate,
  selectedTime,
  selectedDuration,
  timeSlots,
  onDateChange,
  onTimeChange,
  calculateEndTime,
}: DateTimeSelectionProps) {
  return (
    <div className="space-y-4">
      <h3 className="text-lg font-semibold text-white flex items-center">
        <Clock className="mr-2 h-5 w-5" />
        Date et heure
      </h3>

      <div className="grid md:grid-cols-2 gap-4">
        <div className="space-y-2">
          <Label className="text-gray-300">Date *</Label>
          <Input
            type="date"
            value={selectedDate}
            onChange={(e) => onDateChange(e.target.value)}
            className="bg-gray-800/50 border-gray-600 text-white focus:border-yellow-400 focus:ring-yellow-400"
            required
          />
        </div>

        <div className="space-y-2">
          <Label className="text-gray-300">Heure de début *</Label>
          <Select value={selectedTime} onValueChange={onTimeChange}>
            <SelectTrigger className="bg-gray-800/50 border-gray-600 text-white focus:border-yellow-400 focus:ring-yellow-400">
              <SelectValue placeholder="Sélectionnez l'heure" />
            </SelectTrigger>
            <SelectContent className="bg-gray-800 border-gray-600">
              {timeSlots.map((time) => (
                <SelectItem key={time} value={time} className="text-white hover:bg-gray-700">
                  {time}
                  {selectedDuration && ` - ${calculateEndTime(time, selectedDuration)}`}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>
      </div>
    </div>
  )
}
