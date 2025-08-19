"use client"

import {Input} from "@/components/ui/input"
import {Label} from "@/components/ui/label"
import {Clock} from "lucide-react"

interface DateTimeSelectionProps {
    selectedDate: string
    selectedStartTime: string
    selectedEndTime: string
    selectedDuration: string
    timeSlots: string[]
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
                                      selectedDuration,
                                      timeSlots,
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

const calculateTotalDuration= () => {
        if (!selectedStartTime || !selectedEndTime) {
            console.warn("Start time or end time is not selected.")
            return
        }
    console.log(`Calculating total duration for start time: ${selectedStartTime}, end time: ${selectedEndTime}`);
}


    return (
        <div className="space-y-4">
            <h3 className="text-lg font-semibold text-white flex items-center">
                <Clock className="mr-2 h-5 w-5"/>
                Date et heure
            </h3>

            <div className={"grid md:grid-cols-2 gap-4"}>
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
            </div>
            <div className="grid md:grid-cols-2 gap-4">
                <div className="space-y-2">
                    <label className="text-gray-300">Heure de début *</label>
                    <select
                        value={selectedStartTime}
                        onChange={(e) => emitStart(e.target.value)}
                        className="w-full bg-gray-800/50 border border-gray-600 text-white focus:border-yellow-400 focus:ring-yellow-400 rounded-md py-2 pl-3 pr-10 appearance-none"
                    >
                        <option value="" disabled>Sélectionnez un créneau de début</option>
                        {timeSlots.map((time) => (
                            <option key={time} value={time}>{time}</option>
                        ))}
                    </select>
                </div>

                <div className="space-y-2">
                    <label className="text-gray-300">Heure de fin *</label>
                    <select
                        value={selectedEndTime}
                        onChange={(e) => emitEnd(e.target.value)}
                        className="w-full bg-gray-800/50 border border-gray-600 text-white focus:border-yellow-400 focus:ring-yellow-400 rounded-md py-2 pl-3 pr-10 appearance-none"
                    >
                        <option value="" disabled>Sélectionnez un créneau de fin</option>
                        {timeSlots.map((time) => (
                            <option key={time} value={time}>{time}</option>
                        ))}
                    </select>
                </div>
            </div>
        </div>
    )
}
