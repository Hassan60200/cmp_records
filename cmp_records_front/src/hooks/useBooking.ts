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
import { formatPrice, prorateCents } from "@/lib/money"
import { estimateDeposit, isTrustedCheckoutUrl, serviceMayRequireDeposit } from "@/lib/deposit"
import type { DepositEstimate } from "@/lib/deposit"
import { minDurationProblem, sortServices } from "@/lib/services"
import type { BookableService } from "@/lib/services"

// Réponse 201 de POST /api/bookings (BookingController::create)
interface ApiCreatedBooking {
    message: string
    id: number
    priceCents: number | null // prix figé à la création ; null = service sans tarif
    // "pending" : acompte à payer sur paymentUrl (Stripe Checkout) avant paymentExpiresAt ; "confirmed" : aucun acompte
    status: "pending" | "confirmed"
    depositCents: number | null
    paymentUrl: string | null
    paymentExpiresAt: string | null // "YYYY-MM-DD HH:mm:ss", heure murale de Paris
}

/** Réservation qui vient d'être créée (affichée dans le message de succès). */
export interface CreatedBooking {
    id: number
    serviceName: string
    priceCents: number | null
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

// string envoyée à l'API : "YYYY-MM-DDTHH:mm:00" (sans Z, sans offset) ; 24:00 devient le lendemain 00:00
const formatForApi = (dateISO: string, time: HHmm) => formatWallDateTime(dateISO, toMinutes(time))

// Date locale de FullCalendar (fuseau "local" : heure murale conservée) -> "YYYY-MM-DDTHH:mm"
const toWallDateTime = (d: Date): string =>
    `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}T${fromMinutes(d.getHours() * 60 + d.getMinutes())}`

/** Texte du message de succès : prix figé renvoyé par le back, ou « Tarif à définir ». */
export function createdBookingMessage(booking: CreatedBooking): string {
    const price =
        booking.priceCents === null
            ? "Tarif à définir : le studio vous communiquera le prix de la séance."
            : booking.priceCents === 0
              ? "Prix de la séance : gratuit."
              : `Prix de la séance : ${formatPrice(booking.priceCents)} TTC.`
    return `Réservation #${booking.id} confirmée (${booking.serviceName}). ${price}`
}

export function useBooking() {
    const { user } = useAuth()

    // États principaux
    const [services, setServices] = useState<BookableService[]>([])
    const [selectedServiceId, setSelectedServiceId] = useState<string>("")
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
    const [servicesError, setServicesError] = useState<string>("")
    const [error, setError] = useState<string>("")
    const [success, setSuccess] = useState<string>("")
    // Case « J'accepte les CGV » (obligatoire si un acompte est demandé ; non envoyée au back, qui ne l'enregistre pas)
    const [cgvAccepted, setCgvAccepted] = useState(false)
    // Réservation créée en attente d'acompte : le navigateur part vers Stripe Checkout
    const [isRedirectingToPayment, setIsRedirectingToPayment] = useState(false)

    // Service choisi, retrouvé par son id (= slug, chaîne comme la valeur du <select>)
    const selectedService = useMemo(
        () => services.find((s) => s.id === selectedServiceId) ?? null,
        [services, selectedServiceId],
    )

    // Horaires du jour choisi, fermetures et créneaux pris ce jour-là (minutes depuis minuit, heure du studio)
    const slotMinutes = availability?.slotMinutes ?? 30
    // Durée minimale d'une séance : celle du service choisi (multiple de 30), au moins un créneau
    const minDuration = Math.max(slotMinutes, selectedService?.minDurationMinutes ?? slotMinutes)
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

    // Heures de début : laissent au moins la durée minimale du service libre avant la fermeture ou la prochaine indisponibilité
    const startTimeSlots: HHmm[] = slotContext ? availableStartTimes({ ...slotContext, minDuration }) : []
    // Heures de fin : à partir de début + durée minimale, jusqu'à la fermeture du jour ou la prochaine indisponibilité
    const endTimeSlots: HHmm[] =
        slotContext && selectedStartTime
            ? availableEndTimes({ ...slotContext, start: toMinutes(selectedStartTime), minDuration })
            : []

    // Durée de la séance choisie (minutes) et estimation de son prix (même calcul que le back, qui fige le prix)
    const selectedDurationMinutes: number | null =
        selectedStartTime && selectedEndTime && toMinutes(selectedEndTime) > toMinutes(selectedStartTime)
            ? toMinutes(selectedEndTime) - toMinutes(selectedStartTime)
            : null
    const estimatedPriceCents: number | null =
        selectedService?.hourlyPriceCents != null && selectedDurationMinutes !== null
            ? prorateCents(selectedService.hourlyPriceCents, selectedDurationMinutes)
            : null
    // Acompte en ligne : pourcentage et minimum du service (GET /api/booking/services), même calcul que le back.
    // Durée choisie : l'estimation tranche (acompte < minimum → aucun) ; sinon, tout service à prix positif en demande un.
    const depositEstimate: DepositEstimate | null = selectedService
        ? estimateDeposit(selectedService, estimatedPriceCents)
        : null
    const requiresDeposit =
        depositEstimate !== null
            ? depositEstimate.depositCents !== null
            : serviceMayRequireDeposit(selectedService?.hourlyPriceCents ?? null)

    /** Raison du refus de la séance choisie (null si réservable d'après les infos du front ; le back tranche). */
    const selectedSlotProblem = (): string | null => {
        if (!slotContext || !selectedStartTime || !selectedEndTime) return null
        const start = toMinutes(selectedStartTime)
        const end = toMinutes(selectedEndTime)
        const slotProblem = slotUnavailableReason({ ...slotContext, start, end })
        if (slotProblem) return slotProblem
        return selectedService ? minDurationProblem(selectedService, end - start) : null
    }

    // Sélection dans FullCalendar : jour ouvert, dans les horaires, sans fermeture ni réservation, pas dans le passé,
    // et place pour la durée minimale du service choisi à partir du début sélectionné (la sélection ne fixe que la date)
    const isCalendarSelectionAllowed = (start: Date, end: Date): boolean => {
        if (!availability) return false
        const startWall = toWallDateTime(start)
        const date = startWall.slice(0, 10)
        const day = availability.days.find((d) => d.date === date)
        if (!day) return false
        const startMin = minutesFromDayStart(startWall, date)
        const endMin = Math.max(minutesFromDayStart(toWallDateTime(end), date), startMin + minDuration)
        return (
            slotUnavailableReason({
                day,
                start: startMin,
                end: endMin,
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

    // Services réservables (actifs), dans l'ordre d'affichage du catalogue
    const getServices = async () => {
        try {
            setIsLoadingServices(true)
            setServicesError("")
            const response = await apiFetch("/api/booking/services", { auth: false })
            if (!response.ok) {
                setServicesError(await readApiError(response, "Impossible de charger les services."))
                return
            }
            setServices(sortServices((await response.json()) as BookableService[]))
        } catch (err) {
            console.error("Erreur services:", err)
            setServicesError("Impossible de charger les services.")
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

    // Changement de service : la durée minimale change, les heures choisies sont à refaire
    const handleServiceChange = (serviceId: string) => {
        setSelectedServiceId(serviceId)
        setSelectedStartTime("")
        setSelectedEndTime("")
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

    // Heures (début/fin) : changer le début impose de rechoisir la fin
    const handleStartTimeChange = (t: HHmm) => {
        setSelectedStartTime(t)
        setSelectedEndTime("")
    }
    const handleEndTimeChange = (t: HHmm) => {
        setSelectedEndTime(t)
    }

    // Validation formulaire (tout en local, sans ISO)
    const isFormValid = (): boolean => {
        if (!(selectedService && selectedDate && selectedStartTime && selectedEndTime)) return false
        if (toMinutes(selectedEndTime) <= toMinutes(selectedStartTime)) return false
        // Horaires, fermetures, passé, chevauchement (en heure murale du studio) et durée minimale du service
        if (!selectedDay || selectedSlotProblem() !== null) return false
        if (requiresDeposit && !cgvAccepted) return false
        return !!user
    }

    // Reset
    const resetForm = () => {
        setSelectedServiceId("")
        setSelectedDate("")
        setSelectedStartTime("")
        setSelectedEndTime("")
        setCgvAccepted(false)
    }

    // Création (sans ISO)
    const createBooking = async (e?: React.FormEvent) => {
        if (e) e.preventDefault()
        setError("")
        setSuccess("")

        if (!isFormValid() || !selectedService) {
            if (!selectedService) setError("Veuillez choisir un service")
            else if (!selectedDate) setError("Veuillez choisir une date")
            else if (!selectedStartTime) setError("Veuillez choisir une heure de début")
            else if (!selectedEndTime) setError("Veuillez choisir une heure de fin")
            else if (dateUnavailableMessage) setError(dateUnavailableMessage)
            else {
                const slotProblem = selectedSlotProblem()
                if (slotProblem) setError(slotProblem)
                else if (requiresDeposit && !cgvAccepted)
                    setError("Veuillez accepter les conditions générales de vente pour réserver.")
                else setError("Créneau invalide ou déjà réservé")
            }
            return false
        }

        setIsLoading(true)
        try {
            const minutesToHoursLabel = (m: number) => {
                const h = Math.floor(m / 60)
                const mn = m % 60
                return mn ? `${h}h${String(mn).padStart(2, "0")}` : `${h}h`
            }

            const diffMin = toMinutes(selectedEndTime) - toMinutes(selectedStartTime)
            const startAt = formatForApi(selectedDate, selectedStartTime) // "YYYY-MM-DDTHH:mm:00"
            // Fin à 24:00 : envoyée comme le lendemain 00:00
            const endAt = formatForApi(selectedDate, selectedEndTime)
            // Le client de la réservation est déduit du JWT côté back : pas de champ "user".
            // "service" = slug ; le prix est calculé et figé par le back.
            const bookingData = {
                startAt,
                endAt,
                totalTime: minutesToHoursLabel(diffMin),
                service: selectedService.id,
            }
            const response = await apiFetch("/api/bookings", {
                method: "POST",
                body: JSON.stringify(bookingData),
            })

            if (response.ok) {
                const created = (await response.json()) as ApiCreatedBooking

                // Acompte à payer : redirection vers la page Stripe Checkout renvoyée par le back
                if (created.status === "pending") {
                    if (!isTrustedCheckoutUrl(created.paymentUrl)) {
                        console.error("URL de paiement refusée :", created.paymentUrl)
                        setError(
                            `Votre réservation #${created.id} est en attente d'acompte, mais le lien de paiement reçu est invalide. ` +
                                "Sans paiement, elle sera annulée automatiquement et le créneau libéré. Retrouvez-la dans « Mes réservations » ou contactez le studio si le problème persiste.",
                        )
                        void getBookings()
                        resetForm()
                        return false
                    }
                    setIsRedirectingToPayment(true)
                    window.location.assign(created.paymentUrl)
                    return true
                }

                setSuccess(
                    createdBookingMessage({ id: created.id, serviceName: selectedService.name, priceCents: created.priceCents }),
                )

                setCalendarEvents((prev) => [
                    ...prev,
                    {
                        id: String(created.id),
                        title: `${selectedService.name} - ${user?.firstName || "Vous"}`,
                        start: startAt,
                        end: endAt,
                        backgroundColor: "#facc15",
                        borderColor: "#eab308",
                        textColor: "#000000",
                    },
                ])

                resetForm()
                return true
            } else if (response.status === 409) {
                // Créneau pris entre-temps (par un autre client, réservation confirmée ou en attente d'acompte)
                const message = await readApiError(response, "Ce créneau est déjà réservé.")
                setError(`${message} Le calendrier a été mis à jour : choisissez un autre créneau.`)
                void getBookings()
                return false
            } else if (response.status === 503) {
                // Prestataire de paiement indisponible (rien n'est réservé) ou verrou de réservation non obtenu
                setError(
                    await readApiError(
                        response,
                        "Le paiement en ligne est momentanément indisponible. Aucune réservation n'a été enregistrée, veuillez réessayer dans quelques minutes.",
                    ),
                )
                return false
            } else {
                // 400 (service, durée minimale, horaires, fermeture), 429 : message du back affiché tel quel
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

    // Retour arrière depuis Stripe avec une page restaurée du cache (bfcache) : bouton réactivé, créneaux relus
    useEffect(() => {
        const onPageShow = (event: PageTransitionEvent) => {
            if (!event.persisted) return
            setIsRedirectingToPayment(false)
            void getBookings()
        }
        window.addEventListener("pageshow", onPageShow)
        return () => window.removeEventListener("pageshow", onPageShow)
    }, [])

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
        selectedDate,
        selectedStartTime,
        selectedEndTime,
        selectedDurationMinutes,
        estimatedPriceCents,
        requiresDeposit,
        depositEstimate,
        cgvAccepted,
        isRedirectingToPayment,
        minDuration,
        calendarEvents,
        isLoading,
        isLoadingServices,
        servicesError,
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
        handleDateSelect,
        handleDateChange,
        handleStartTimeChange,
        handleEndTimeChange,
        setCgvAccepted,
        createBooking,
        resetForm,

        // Utilitaires
        isFormValid,
        getServices,
        getBookings,
        getAvailability,
        isCalendarSelectionAllowed,
    }
}
