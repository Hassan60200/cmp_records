"use client"

import { useCallback, useEffect, useState } from "react"
import { apiFetch } from "@/lib/api"
import { formatDuration, getBookingStatus, getServiceLabel, parseApiDate, sortBookings } from "@/lib/bookings"
import type { BookingStatus } from "@/lib/bookings"

// Réponse brute de GET /admin/bookings (AdminBookingController)
interface ApiAdminBooking {
    id: number
    startAt: string // "YYYY-MM-DD HH:mm:ss"
    endAt: string
    totalTime: string | null
    createdAt: string
    // Tous les champs sont null si le client a été supprimé
    user: {
        id: number | null
        firstName: string | null
        lastName: string | null
        email: string | null
    }
    service: {
        id: string // "recording" | "mixing" | "production"
        name: string // "RECORDING" | ...
    }
}

export interface AdminBooking {
    id: number
    clientName: string
    email: string | null
    serviceLabel: string
    startAt: Date
    endAt: Date
    duration: string
    createdAt: Date
    status: BookingStatus
}

const toAdminBooking = (raw: ApiAdminBooking, now: Date): AdminBooking => {
    const endAt = parseApiDate(raw.endAt)
    const fullName = [raw.user.firstName, raw.user.lastName].filter(Boolean).join(" ")
    return {
        id: raw.id,
        clientName: fullName || raw.user.email || "Client supprimé",
        email: raw.user.email,
        serviceLabel: getServiceLabel(raw.service.name),
        startAt: parseApiDate(raw.startAt),
        endAt,
        duration: formatDuration(raw.totalTime),
        createdAt: parseApiDate(raw.createdAt),
        status: getBookingStatus(endAt, now),
    }
}

/** Toutes les réservations (admin), à venir d'abord. */
export function useAdminBookings() {
    const [bookings, setBookings] = useState<AdminBooking[]>([])
    const [isLoading, setIsLoading] = useState(true)
    const [error, setError] = useState<string | null>(null)

    const refresh = useCallback(async () => {
        setIsLoading(true)
        setError(null)
        try {
            const res = await apiFetch("/admin/bookings")
            if (!res.ok) throw new Error(`HTTP ${res.status}`)
            const data = (await res.json()) as ApiAdminBooking[]
            const now = new Date()
            setBookings(sortBookings(data.map((b) => toAdminBooking(b, now))))
        } catch (err) {
            console.error("Erreur lors du chargement des réservations :", err)
            setError("Impossible de charger les réservations.")
        } finally {
            setIsLoading(false)
        }
    }, [])

    useEffect(() => {
        void refresh()
    }, [refresh])

    /** Annule (supprime) une réservation ; le back prévient le client par e-mail si la séance est à venir. */
    const cancelBooking = useCallback(async (id: number): Promise<{ ok: true } | { ok: false; message: string }> => {
        try {
            const res = await apiFetch(`/api/bookings/${id}`, { method: "DELETE" })
            if (res.status === 404) {
                setBookings((prev) => prev.filter((b) => b.id !== id))
                return { ok: false, message: "Cette réservation n'existe plus." }
            }
            if (!res.ok) throw new Error(`HTTP ${res.status}`)
            setBookings((prev) => prev.filter((b) => b.id !== id))
            return { ok: true }
        } catch (err) {
            console.error("Erreur lors de l'annulation :", err)
            return { ok: false, message: "Impossible d'annuler la réservation. Réessayez." }
        }
    }, [])

    const upcomingCount = bookings.filter((b) => b.status === "upcoming").length

    return { bookings, upcomingCount, pastCount: bookings.length - upcomingCount, isLoading, error, refresh, cancelBooking }
}
