"use client"

import { useState, useEffect, useMemo } from "react"
import { useAuth } from "@/hooks/useAuth"

// Types
export interface Service {
    id: string
    name: string
    description: string
    icon: string
    duration: string[]
    price: { [key: string]: number }
}

export interface BookingFormData {
    serviceId: string
    startAt: string
    endAt: string
    totalTime: string
}

export interface CalendarEvent {
    id: string
    title: string
    start: string
    end: string
    backgroundColor: string
    borderColor: string
    textColor: string
}

type HHmm = string // "HH:mm"

// -- Helpers temps
const toMinutes = (hhmm: string): number => {
    const [h, m] = hhmm.split(":").map(Number)
    return h * 60 + m
}
const fromMinutes = (min: number): HHmm => {
    const h = Math.floor(min / 60)
    const m = min % 60
    return `${String(h).padStart(2, "0")}:${String(m).padStart(2, "0")}`
}
// accepte "90", "01:30", "1h30", "60m", "2h"
const durationToMinutes = (raw: string): number => {
    if (!raw) return 0
    const s = raw.toLowerCase()
    if (/^\d+$/.test(s)) return parseInt(s, 10)
    if (/^\d{1,2}:\d{2}$/.test(s)) return toMinutes(s)
    const h = /(\d+)\s*h/.exec(s)?.[1]
    const m = /(\d+)\s*m/.exec(s)?.[1]
    return (h ? parseInt(h, 10) * 60 : 0) + (m ? parseInt(m, 10) : 0)
}
const isOverlap = (aStart: Date, aEnd: Date, bStart: Date, bEnd: Date) =>
    aStart < bEnd && bStart < aEnd

// fabrique des créneaux HH:mm
const buildTimeSlots = (start: HHmm, end: HHmm, stepMin = 30): HHmm[] => {
    const slots: HHmm[] = []
    for (let m = toMinutes(start); m <= toMinutes(end); m += stepMin) {
        slots.push(fromMinutes(m))
    }
    return slots
}

// -- NO-ISO helpers
const makeLocalDate = (dateISO: string, time: HHmm) =>
    new Date(`${dateISO}T${time}:00`) // Date locale pour comparaisons
const formatForApi = (dateISO: string, time: HHmm) =>
    `${dateISO}T${time}:00` // string envoyée à l’API (sans Z, sans offset)

export function useBooking() {
    const { user, token } = useAuth()

    // États principaux
    const [services, setServices] = useState<Service[]>([])
    const [selectedServiceId, setSelectedServiceId] = useState<string>("")
    const [selectedService, setSelectedService] = useState<Service | null>(null)
    const [selectedDuration, setSelectedDuration] = useState<string>("")
    const [selectedDate, setSelectedDate] = useState("")
    const [selectedStartTime, setSelectedStartTime] = useState<HHmm>("")
    const [selectedEndTime, setSelectedEndTime] = useState<HHmm>("")
    const [calendarEvents, setCalendarEvents] = useState<CalendarEvent[]>([])

    // États de chargement et erreurs
    const [isLoading, setIsLoading] = useState(false)
    const [isLoadingServices, setIsLoadingServices] = useState(true)
    const [error, setError] = useState<string>("")
    const [success, setSuccess] = useState<string>("")

    // slots configurables
    const timeSlots = useMemo(() => buildTimeSlots("08:00", "20:00", 30), [])

    // Récupérer les services
    const getServices = async () => {
        try {
            setIsLoadingServices(true)
            const response = await fetch("https://localhost:8000/api/booking/services", {
                method: "GET",
                headers: { "Content-Type": "application/json" },
            })
            if (!response.ok) throw new Error(`HTTP ${response.status}`)
            const data = await response.json()
            setServices(data)
        } catch (err) {
            console.error("Erreur services:", err)
            setError("Impossible de charger les services")
        } finally {
            setIsLoadingServices(false)
        }
    }

    // Récupérer les réservations existantes
    const getBookings = async () => {
        try {
            const response = await fetch("https://localhost:8000/api/bookings", {
                method: "GET",
                headers: {
                    "Content-Type": "application/json",
                    ...(token && { Authorization: `Bearer ${token}` }),
                },
            })
            if (!response.ok) return
            const data = await response.json()
            const events: CalendarEvent[] =
                data["hydra:member"]?.map((booking: any) => ({
                    id: booking.id,
                    title: `${booking.service} - ${booking.user?.firstName || "Client"}`,
                    start: booking.startAt, // peu importe ISO ou pas, on parse en Date côté client
                    end: booking.endAt,
                    backgroundColor: "#ef4444",
                    borderColor: "#dc2626",
                    textColor: "#ffffff",
                })) || []
            setCalendarEvents(events)
        } catch (err) {
            console.error("Erreur bookings:", err)
        }
    }

    // Changement de service
    const handleServiceChange = (serviceId: string) => {
        setSelectedServiceId(serviceId)
        const service = services.find((s) => s.id === serviceId) || null
        setSelectedService(service)
        setSelectedDuration("")
        setSelectedStartTime("")
        setSelectedEndTime("")
    }

    // Durée
    const handleDurationChange = (d: string) => {
        setSelectedDuration(d)
        if (selectedStartTime) {
            const end = calculateEndTime(selectedStartTime, d)
            setSelectedEndTime(end || "")
        }
    }

    // Date (via calendrier ou input)
    const handleDateSelect = (selectInfo: any) => {
        const date = selectInfo.startStr.split("T")[0]
        setSelectedDate(date)
    }
    const handleDateChange = (date: string) => {
        setSelectedDate(date)
    }

    // Heures (début/fin)
    const handleStartTimeChange = (t: HHmm) => {
        setSelectedStartTime(t)
        if (selectedDuration) {
            const end = calculateEndTime(t, selectedDuration)
            setSelectedEndTime(end || "")
        } else {
            setSelectedEndTime("")
        }
    }
    const handleEndTimeChange = (t: HHmm) => {
        setSelectedEndTime(t)
    }

    // Calcul fin basé sur durée
    const calculateEndTime = (startTime: HHmm, duration: string): HHmm => {
        if (!startTime || !duration) return ""
        const startMin = toMinutes(startTime)
        const durMin = durationToMinutes(duration)
        return fromMinutes(startMin + durMin)
    }

    // Prix
    const calculatePrice = (): number => {
        if (!selectedService || !selectedDuration) return 0
        const raw = selectedService.price[selectedDuration]
        if (typeof raw === "number") return raw
        const durMin = durationToMinutes(selectedDuration)
        const mmKey = `${durMin}`
        const hhmmKey = fromMinutes(durMin)
        return selectedService.price[mmKey] ?? selectedService.price[hhmmKey] ?? 0
    }

    // Validation formulaire (tout en local, sans ISO)
    const isFormValid = (): boolean => {
        if (!(selectedServiceId && selectedDate && selectedStartTime)) return false
        const hasDurationOrEnd = !!(selectedDuration || selectedEndTime)
        if (!hasDurationOrEnd) return false
        if (selectedEndTime && toMinutes(selectedEndTime) <= toMinutes(selectedStartTime)) return false

        if (selectedService?.duration?.length) {
            const allowed = selectedService.duration.map(durationToMinutes)
            if (selectedDuration && !allowed.includes(durationToMinutes(selectedDuration))) return false
        }

        const endHH = selectedEndTime || calculateEndTime(selectedStartTime, selectedDuration)
        if (!endHH) return false

        // comparaisons locales (même jour)
        const s = makeLocalDate(selectedDate, selectedStartTime)
        const e = makeLocalDate(selectedDate, endHH)
        if (e <= s) return false

        const overlap = calendarEvents.some((ev) => {
            const evS = new Date(ev.start)
            const evE = new Date(ev.end)
            return isOverlap(s, e, evS, evE)
        })
        if (overlap) return false

        return !!user
    }

    // Reset
    const resetForm = () => {
        setSelectedServiceId("")
        setSelectedService(null)
        setSelectedDuration("")
        setSelectedDate("")
        setSelectedStartTime("")
        setSelectedEndTime("")
    }

    // Création (sans ISO)
    const createBooking = async (e?: React.FormEvent) => {
        if (e) e.preventDefault()

        if (!isFormValid()) {
            if (!selectedServiceId) setError("Veuillez choisir un service")
            else if (!selectedDate) setError("Veuillez choisir une date")
            else if (!selectedStartTime) setError("Veuillez choisir une heure de début")
            else if (!(selectedDuration || selectedEndTime)) setError("Veuillez choisir une durée ou une heure de fin")
            else setError("Créneau invalide ou déjà réservé")
            return false
        }

        setIsLoading(true)
        try {
            const minutesToHoursLabel = (m: number) => {
                const h = Math.floor(m / 60)
                const mn = m % 60
                return mn ? `${h}h${String(mn).padStart(2, "0")}` : `${h}h`
            }


            const endHH = selectedEndTime || calculateEndTime(selectedStartTime, selectedDuration)

            const diffMin = toMinutes(endHH) - toMinutes(selectedStartTime)

            const totalHours =
                selectedDuration
                    ? minutesToHoursLabel(durationToMinutes(selectedDuration)) // durée choisie
                    : minutesToHoursLabel(diffMin)                             // calcul début/fin

            const startAt = formatForApi(selectedDate, selectedStartTime) // "YYYY-MM-DDTHH:mm:00"
            const endAt = formatForApi(selectedDate, endHH)
            const bookingData = {
                startAt,
                endAt,
                totalTime: String(totalHours), // <-- en HEURES (décimal)
                // totalTime: minutesToHoursLabel(selectedDuration ? durationToMinutes(selectedDuration) : diffMin), // <-- si tu préfères "1h30"
                createdAt: new Date().toISOString().replace("T", " ").substring(0, 19),
                user: `/api/users/${user!.id}`,
                service: selectedServiceId,
            }
            console.log(bookingData)
            const response = await fetch("https://localhost:8000/api/bookings", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Authorization: `Bearer ${token}`,
                },
                body: JSON.stringify(bookingData),
            })

            if (response.ok) {
                const newBooking = await response.json()
                setSuccess("Réservation créée avec succès !")

                setCalendarEvents((prev) => [
                    ...prev,
                    {
                        id: newBooking.id,
                        title: `${selectedService?.name} - ${user!.firstName || "Vous"}`,
                        start: startAt,
                        end: endAt,
                        backgroundColor: "#facc15",
                        borderColor: "#eab308",
                        textColor: "#000000",
                    },
                ])

                resetForm()
                return true
            } else {
                const errorData = await response.json().catch(() => ({}))
                setError(errorData.message || "Erreur lors de la création de la réservation")
                return false
            }
        } catch (err) {
            console.error("Erreur création:", err)
            setError("Erreur de connexion au serveur")
            return false
        } finally {
            setIsLoading(false)
        }
    }

    // Initialisation
    useEffect(() => {
        getServices()
        getBookings()
    }, [])

    // désactiver les créneaux passés pour la date du jour
    const isPastForSelectedDate = (time: HHmm) => {
        if (!selectedDate) return false
        const now = new Date()
        const slot = makeLocalDate(selectedDate, time)
        return slot < now
    }

    return {
        // États
        services,
        selectedServiceId,
        selectedService,
        selectedDuration,
        selectedDate,
        selectedStartTime,
        selectedEndTime,
        calendarEvents,
        isLoading,
        isLoadingServices,
        error,
        success,
        timeSlots,

        // Actions
        handleServiceChange,
        handleDurationChange,
        handleDateSelect,
        handleDateChange,
        handleStartTimeChange,
        handleEndTimeChange,
        createBooking,
        resetForm,

        // Utilitaires
        calculateEndTime,
        calculatePrice,
        isFormValid,
        getServices,
        getBookings,
        isPastForSelectedDate,
    }
}
