"use client"

import { apiFetch, readApiError } from "@/lib/api"
import { useState, useEffect, useMemo } from "react"
import { useAuth } from "@/hooks/useAuth"
import type { DateSelectArg } from "@fullcalendar/core"
import {
    availableEndTimes,
    availableStartTimes,
    closedDayMessage,
    formatWallDateTime,
    fromMinutes,
    intervalsForDay,
    minutesFromDayStart,
    slotUnavailableReason,
    studioNow,
    toMinutes,
} from "@/lib/studio-availability"
import type { StudioAvailability } from "@/lib/studio-availability"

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

type HHmm = string // "HH:mm" ("24:00" possible en heure de fin : minuit)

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

// string envoyée à l'API : "YYYY-MM-DDTHH:mm:00" (sans Z, sans offset) ; 24:00 devient le lendemain 00:00
const formatForApi = (dateISO: string, time: HHmm) => formatWallDateTime(dateISO, toMinutes(time))

// Date locale de FullCalendar (fuseau "local" : heure murale conservée) -> "YYYY-MM-DDTHH:mm"
const toWallDateTime = (d: Date): string =>
    `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}T${fromMinutes(d.getHours() * 60 + d.getMinutes())}`

export function useBooking() {
    const { user } = useAuth()

    // États principaux
    const [services, setServices] = useState<Service[]>([])
    const [selectedServiceId, setSelectedServiceId] = useState<string>("")
    const [selectedService, setSelectedService] = useState<Service | null>(null)
    const [selectedDuration, setSelectedDuration] = useState<string>("")
    const [selectedDate, setSelectedDate] = useState("")
    const [selectedStartTime, setSelectedStartTime] = useState<HHmm>("")
    const [selectedEndTime, setSelectedEndTime] = useState<HHmm>("")
    const [calendarEvents, setCalendarEvents] = useState<CalendarEvent[]>([])
    const [availability, setAvailability] = useState<StudioAvailability | null>(null)
    const [isLoadingAvailability, setIsLoadingAvailability] = useState(true)
    const [availabilityError, setAvailabilityError] = useState<string>("")

    // États de chargement et erreurs
    const [isLoading, setIsLoading] = useState(false)
    const [isLoadingServices, setIsLoadingServices] = useState(true)
    const [error, setError] = useState<string>("")
    const [success, setSuccess] = useState<string>("")

    // Horaires du jour choisi, fermetures et créneaux pris ce jour-là (minutes depuis minuit, heure du studio)
    const slotMinutes = availability?.slotMinutes ?? 30
    const selectedDay = useMemo(
        () => availability?.days.find((d) => d.date === selectedDate) ?? null,
        [availability, selectedDate],
    )
    const dayClosures = useMemo(
        () => (availability && selectedDate ? intervalsForDay(availability.closures, selectedDate) : []),
        [availability, selectedDate],
    )
    const dayBookings = useMemo(
        () =>
            selectedDate
                ? intervalsForDay(calendarEvents.map((ev) => ({ startAt: ev.start, endAt: ev.end })), selectedDate)
                : [],
        [calendarEvents, selectedDate],
    )

    // Pourquoi aucune heure n'est proposée pour la date choisie (null si la date est réservable)
    const dateUnavailableMessage: string | null = (() => {
        if (!selectedDate || !availability) return null
        if (!selectedDay)
            return "Les réservations ne sont ouvertes que sur les dates affichées dans le calendrier."
        if (!selectedDay.open) return closedDayMessage(selectedDay)
        return null
    })()

    const slotContext = selectedDay
        ? { day: selectedDay, slotMinutes, closures: dayClosures, blocked: dayBookings, now: studioNow() }
        : null

    // Heures de début : tiennent compte de la durée choisie (sinon un créneau de 30 min doit être libre)
    const startTimeSlots: HHmm[] = slotContext
        ? availableStartTimes({
              ...slotContext,
              minDuration: selectedDuration ? durationToMinutes(selectedDuration) : slotMinutes,
          })
        : []
    // Heures de fin : jusqu'à la fermeture du jour ou la prochaine indisponibilité (fermeture, réservation)
    const endTimeSlots: HHmm[] =
        slotContext && selectedStartTime ? availableEndTimes({ ...slotContext, start: toMinutes(selectedStartTime) }) : []

    /** Raison du refus de la séance choisie (null si réservable d'après les infos du front ; le back tranche). */
    const selectedSlotProblem = (): string | null => {
        if (!slotContext || !selectedStartTime) return null
        const endHH = selectedEndTime || calculateEndTime(selectedStartTime, selectedDuration)
        if (!endHH) return null
        return slotUnavailableReason({ ...slotContext, start: toMinutes(selectedStartTime), end: toMinutes(endHH) })
    }

    // Sélection dans FullCalendar : jour ouvert, dans les horaires, sans fermeture ni réservation, pas dans le passé
    const isCalendarSelectionAllowed = (start: Date, end: Date): boolean => {
        if (!availability) return false
        const startWall = toWallDateTime(start)
        const date = startWall.slice(0, 10)
        const day = availability.days.find((d) => d.date === date)
        if (!day) return false
        const startMin = minutesFromDayStart(startWall, date)
        return (
            slotUnavailableReason({
                day,
                start: startMin,
                end: minutesFromDayStart(toWallDateTime(end), date),
                slotMinutes: availability.slotMinutes,
                closures: intervalsForDay(availability.closures, date),
                blocked: intervalsForDay(calendarEvents.map((ev) => ({ startAt: ev.start, endAt: ev.end })), date),
                now: studioNow(),
            }) === null
        )
    }

    // Horaires et fermetures du studio (route publique ; 400 éventuel affiché tel quel)
    const getAvailability = async () => {
        try {
            setIsLoadingAvailability(true)
            setAvailabilityError("")
            const response = await apiFetch("/api/booking/availability", { auth: false })
            if (!response.ok) {
                setAvailabilityError(await readApiError(response, "Impossible de charger les horaires du studio."))
                return
            }
            setAvailability((await response.json()) as StudioAvailability)
        } catch (err) {
            console.error("Erreur horaires:", err)
            setAvailabilityError("Impossible de charger les horaires du studio.")
        } finally {
            setIsLoadingAvailability(false)
        }
    }

    // Récupérer les services
    const getServices = async () => {
        try {
            setIsLoadingServices(true)
            const response = await apiFetch("/api/booking/services", { auth: false })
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

    // Récupérer les créneaux déjà pris (aucune donnée client : seulement début et fin)
    const getBookings = async () => {
        try {
            // Route publique : un 401 ne déclenche pas de redirection vers /login
            const response = await apiFetch("/api/booking/slots", { auth: false })
            if (!response.ok) return
            const slots: { startAt: string; endAt: string }[] = await response.json()
            const events: CalendarEvent[] = slots.map((slot) => ({
                id: `${slot.startAt}-${slot.endAt}`,
                title: "Réservé",
                start: slot.startAt,
                end: slot.endAt,
                backgroundColor: "#ef4444",
                borderColor: "#dc2626",
                textColor: "#ffffff",
            }))
            setCalendarEvents(events)
        } catch (err) {
            console.error("Erreur créneaux:", err)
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
    // Changer de jour invalide les heures choisies (horaires et disponibilités propres à chaque jour)
    const handleDateChange = (date: string) => {
        if (date !== selectedDate) {
            setSelectedStartTime("")
            setSelectedEndTime("")
        }
        setSelectedDate(date)
    }
    const handleDateSelect = (selectInfo: DateSelectArg) => {
        handleDateChange(toWallDateTime(selectInfo.start).slice(0, 10))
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

        // Horaires, fermetures, passé et chevauchement (en heure murale du studio)
        if (!selectedDay || selectedSlotProblem() !== null) return false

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
            else if (dateUnavailableMessage) setError(dateUnavailableMessage)
            else setError(selectedSlotProblem() ?? "Créneau invalide ou déjà réservé")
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
            // Fin à 24:00 : envoyée comme le lendemain 00:00
            const endAt = formatForApi(selectedDate, endHH)
            // Le client de la réservation est déduit du JWT côté back : pas de champ "user"
            const bookingData = {
                startAt,
                endAt,
                totalTime: String(totalHours),
                service: selectedServiceId,
            }
            const response = await apiFetch("/api/bookings", {
                method: "POST",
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
                // 400 (horaires, fermeture), 409 (créneau pris) : message du back affiché tel quel
                setError(await readApiError(response, "Erreur lors de la création de la réservation"))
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
        getAvailability()
    }, [])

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
        availability,
        isLoadingAvailability,
        availabilityError,
        startTimeSlots,
        endTimeSlots,
        dateUnavailableMessage,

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
        getAvailability,
        isCalendarSelectionAllowed,
    }
}
