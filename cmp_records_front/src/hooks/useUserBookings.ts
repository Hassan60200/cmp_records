"use client"

import { useCallback, useEffect, useState } from "react"
import { apiFetch, readApiError } from "@/lib/api"
import { formatDuration, getBookingTiming, parseApiDate, sortBookings } from "@/lib/bookings"
import type { BookingStatus, BookingTiming } from "@/lib/bookings"
import { getServiceLabel, getServiceSlug } from "@/lib/services"
import type { ApiBookingService } from "@/lib/services"

// Réponse brute de GET /api/bookings/user/{userId} (BookingController::listForUser)
interface ApiUserBooking {
    id: number
    startAt: string // "YYYY-MM-DD HH:mm:ss"
    endAt: string
    totalTime: string // "HH:mm:ss"
    createdAt: string
    updatedAt: string | null
    status: BookingStatus
    cancelledAt: string | null // "YYYY-MM-DD HH:mm:ss"
    service: ApiBookingService
    priceCents: number | null // prix figé à la création ; null = service sans tarif
}

// Réponse 200 de POST /api/bookings/{id}/cancel (BookingController::cancel)
interface ApiCancelBookingResponse {
    message: string
    id: number
    status: BookingStatus
    cancelledAt: string // "YYYY-MM-DD HH:mm:ss"
}

export interface UserBooking {
    id: number
    serviceSlug: string
    serviceLabel: string // nom réel du service
    priceCents: number | null
    startAt: Date
    endAt: Date
    // Heures murales du studio telles que renvoyées par le back ("YYYY-MM-DD HH:mm:ss"), pour l'export .ics
    startAtWallClock: string
    endAtWallClock: string
    duration: string // "2h", "1h30"
    createdAt: Date
    status: BookingStatus
    cancelledAt: Date | null
    timing: BookingTiming
}

export type CancelResult = { ok: true } | { ok: false; message: string }

const toUserBooking = (raw: ApiUserBooking, now: Date): UserBooking => {
    const endAt = parseApiDate(raw.endAt)
    return {
        id: raw.id,
        serviceSlug: getServiceSlug(raw.service),
        serviceLabel: getServiceLabel(raw.service),
        priceCents: raw.priceCents ?? null,
        startAt: parseApiDate(raw.startAt),
        endAt,
        startAtWallClock: raw.startAt,
        endAtWallClock: raw.endAt,
        duration: formatDuration(raw.totalTime),
        createdAt: parseApiDate(raw.createdAt),
        status: raw.status,
        cancelledAt: raw.cancelledAt ? parseApiDate(raw.cancelledAt) : null,
        timing: getBookingTiming(endAt, now),
    }
}

/** Réservations d'un utilisateur, de la plus proche à venir à la plus ancienne. */
export function useUserBookings(userId: number | null | undefined) {
    const [bookings, setBookings] = useState<UserBooking[]>([])
    const [isLoading, setIsLoading] = useState(false)
    const [error, setError] = useState<string | null>(null)

    const refresh = useCallback(async () => {
        if (!userId) return
        setIsLoading(true)
        setError(null)
        try {
            const res = await apiFetch(`/api/bookings/user/${userId}`)
            if (!res.ok) throw new Error(`HTTP ${res.status}`)
            const data = (await res.json()) as ApiUserBooking[]
            const now = new Date()
            setBookings(sortBookings(data.map((b) => toUserBooking(b, now))))
        } catch (err) {
            console.error("Erreur de chargement des réservations :", err)
            setError("Impossible de charger vos réservations.")
        } finally {
            setIsLoading(false)
        }
    }, [userId])

    useEffect(() => {
        void refresh()
    }, [refresh])

    /**
     * Annulation par le client (POST /api/bookings/{id}/cancel). La réservation reste dans la liste avec son
     * nouveau statut. En cas de refus (409 : déjà annulée ou à moins de 48 h), on renvoie le message du back.
     */
    const cancelBooking = useCallback(async (id: number): Promise<CancelResult> => {
        try {
            const res = await apiFetch(`/api/bookings/${id}/cancel`, { method: "POST" })
            if (res.ok) {
                const data = (await res.json()) as ApiCancelBookingResponse
                setBookings((prev) =>
                    prev.map((b) =>
                        b.id === id ? { ...b, status: data.status, cancelledAt: parseApiDate(data.cancelledAt) } : b,
                    ),
                )
                return { ok: true }
            }
            if (res.status === 409) {
                return { ok: false, message: await readApiError(res, "Cette réservation ne peut plus être annulée.") }
            }
            if (res.status === 403) {
                return { ok: false, message: "Vous ne pouvez annuler que vos propres réservations." }
            }
            if (res.status === 404) {
                return { ok: false, message: "Cette réservation n'existe plus." }
            }
            throw new Error(`HTTP ${res.status}`)
        } catch (err) {
            console.error("Erreur lors de l'annulation :", err)
            return { ok: false, message: "Impossible d'annuler la réservation. Réessayez plus tard." }
        }
    }, [])

    const upcomingCount = bookings.filter((b) => b.timing === "upcoming" && b.status !== "cancelled").length

    return { bookings, upcomingCount, isLoading, error, refresh, cancelBooking }
}
