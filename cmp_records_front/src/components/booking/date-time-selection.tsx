"use client"

import {Input} from "@/components/ui/input"
import {Label} from "@/components/ui/label"
import {AlertCircle, Clock} from "lucide-react"
import {formatTimeLabel} from "@/lib/studio-availability"
import {formatMinutes} from "@/lib/services"

interface DateTimeSelectionProps {
    selectedDate: string
    selectedStartTime: string
    selectedEndTime: string
    // Durée minimale du service choisi (minutes), null si aucun service choisi
    minDuration: number | null
    // Heures proposées, calculées par useBooking à partir des horaires du jour (GET /api/booking/availability)
    startTimeSlots: string[]
    endTimeSlots: string[]
    // Bornes du calendrier de réservation ("YYYY-MM-DD")
    minDate?: string
    maxDate?: string
    // Raison pour laquelle la date choisie n'est pas réservable (jour fermé…)
    dateUnavailableMessage?: string | null
    onDateChange: (date: string) => void

    // Noms possibles (tous optionnels, on choisit le premier défini)
    onStartTimeChange?: (time: string) => void
    onEndTimeChange?: (time: string) => void
    onTimeStartChange?: (time: string) => void
    onTimeEndChange?: (time: string) => void
    onTimeChange?: (time: string) => void
}

export function DateTimeSelection({
                                      selectedDate,
                                      selectedStartTime,
                                      selectedEndTime,
                                      startTimeSlots,
                                      endTimeSlots,
                                      minDuration,
                                      minDate,
                                      maxDate,
                                      dateUnavailableMessage,
                                      onDateChange,
                                      onStartTimeChange,
                                      onEndTimeChange,
                                      onTimeStartChange,
                                      onTimeEndChange,
                                      onTimeChange,
                                  }: DateTimeSelectionProps) {

    const emitStart = (time: string) => {
        if (!selectedDate) {
            alert("Veuillez d'abord sélectionner une date.")
            return
        }
        const fn = onStartTimeChange ?? onTimeStartChange ?? onTimeChange
        if (fn) fn(time)
    }

    const emitEnd = (time: string) => {
        if (!selectedDate) {
            alert("Veuillez d'abord sélectionner une date.")
            return
        }
        const fn = onEndTimeChange ?? onTimeEndChange ?? onTimeChange
        if (fn) fn(time)
    }

    return (
        <div className="space-y-4">
            <h3 className="text-lg font-semibold text-white flex items-center">
                <Clock className="mr-2 h-5 w-5"/>
                Date et heure
            </h3>

            <div className={"grid md:grid-cols-2 gap-4"}>
                <div className="space-y-2">
                    <Label htmlFor="booking-date" className="text-gray-300">Date *</Label>
                    <Input
                        id="booking-date"
                        type="date"
                        min={minDate}
                        max={maxDate}
                        value={selectedDate}
                        aria-invalid={dateUnavailableMessage ? true : undefined}
                        aria-describedby={dateUnavailableMessage ? "booking-date-error" : undefined}
                        onChange={(e) => onDateChange(e.target.value)}
                        className="bg-gray-800/50 border-gray-600 text-white focus:border-yellow-400 focus:ring-yellow-400"
                        required
                    />
                </div>
            </div>
            {dateUnavailableMessage && (
                <p id="booking-date-error" role="alert" className="flex items-center text-sm text-red-300">
                    <AlertCircle className="mr-2 h-4 w-4" aria-hidden="true"/>
                    {dateUnavailableMessage}
                </p>
            )}
            {selectedDate && !dateUnavailableMessage && startTimeSlots.length === 0 && (
                <p role="status" className="text-sm text-gray-400">
                    Plus aucun créneau disponible ce jour-là.
                </p>
            )}
            <div className="grid md:grid-cols-2 gap-4">
                <div className="space-y-2">
                    <label htmlFor="booking-start-time" className="text-gray-300">Heure de début *</label>
                    <select
                        id="booking-start-time"
                        value={selectedStartTime}
                        disabled={startTimeSlots.length === 0}
                        onChange={(e) => emitStart(e.target.value)}
                        className="w-full bg-gray-800/50 border border-gray-600 text-white focus:border-yellow-400 focus:ring-yellow-400 rounded-md py-2 pl-3 pr-10 appearance-none"
                    >
                        <option value="" disabled>Sélectionnez un créneau de début</option>
                        {startTimeSlots.map((time) => (
                            <option key={time} value={time}>{time}</option>
                        ))}
                    </select>
                </div>

                <div className="space-y-2">
                    <label htmlFor="booking-end-time" className="text-gray-300">Heure de fin *</label>
                    <select
                        id="booking-end-time"
                        value={selectedEndTime}
                        disabled={endTimeSlots.length === 0}
                        aria-describedby={minDuration !== null ? "booking-end-time-hint" : undefined}
                        onChange={(e) => emitEnd(e.target.value)}
                        className="w-full bg-gray-800/50 border border-gray-600 text-white focus:border-yellow-400 focus:ring-yellow-400 rounded-md py-2 pl-3 pr-10 appearance-none"
                    >
                        <option value="" disabled>
                            {selectedStartTime ? "Sélectionnez un créneau de fin" : "Choisissez d'abord l'heure de début"}
                        </option>
                        {endTimeSlots.map((time) => (
                            <option key={time} value={time}>{formatTimeLabel(time)}</option>
                        ))}
                    </select>
                    {minDuration !== null && (
                        <p id="booking-end-time-hint" className="text-xs text-gray-400">
                            Séance de {formatMinutes(minDuration)} minimum pour ce service.
                        </p>
                    )}
                </div>
            </div>
        </div>
    )
}
