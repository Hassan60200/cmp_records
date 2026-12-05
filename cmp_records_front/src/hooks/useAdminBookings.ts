"use client"

import { useCallback, useEffect, useState } from "react"
import { apiFetch, readApiError } from "@/lib/api"
import { formatDuration, getBookingTiming, getServiceLabel, parseApiDate, sortBookings } from "@/lib/bookings"
import type { BookingStatus, BookingTiming } from "@/lib/bookings"

// Réponse brute de GET /admin/bookings (AdminBookingController)
interface ApiAdminBooking {
    id: number
    startAt: string // "YYYY-MM-DD HH:mm:ss"
    endAt: string
    totalTime: string | null
    createdAt: string
    status: BookingStatus
    cancelledAt: string | null // "YYYY-MM-DD HH:mm:ss"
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
    cancelledAt: Date | null
    timing: BookingTiming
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
        status: raw.status,
        cancelledAt: raw.cancelledAt ? parseApiDate(raw.cancelledAt) : null,
        timing: getBookingTiming(endAt, now),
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

    /**
     * Annulation par le studio (DELETE /api/bookings/{id}, annulation logique, 204) : la réservation reste
     * dans la liste avec le statut "cancelled". Le back prévient le client par e-mail si la séance n'a pas commencé.
     */
    const cancelBooking = useCallback(async (id: number): Promise<{ ok: true } | { ok: false; message: string }> => {
        const markCancelled = (cancelledAt: Date | null) =>
            setBookings((prev) =>
                prev.map((b) => (b.id === id ? { ...b, status: "cancelled", cancelledAt: cancelledAt ?? b.cancelledAt } : b)),
            )
        try {
            const res = await apiFetch(`/api/bookings/${id}`, { method: "DELETE" })
            if (res.status === 404) {
                setBookings((prev) => prev.filter((b) => b.id !== id))
                return { ok: false, message: "Cette réservation n'existe plus." }
            }
            if (res.status === 409) {
                // Seul cas de 409 côté admin : réservation déjà annulée (par le client entre-temps, par exemple)
                markCancelled(null)
                return { ok: false, message: await readApiError(res, "Cette réservation est déjà annulée.") }
            }
            if (!res.ok) throw new Error(`HTTP ${res.status}`)
            // 204 sans corps : date d'annulation approximée côté navigateur
            markCancelled(new Date())
            return { ok: true }
        } catch (err) {
            console.error("Erreur lors de l'annulation :", err)
            return { ok: false, message: "Impossible d'annuler la réservation. Réessayez." }
        }
    }, [])

    const active = bookings.filter((b) => b.status !== "cancelled")
    const upcomingCount = active.filter((b) => b.timing === "upcoming").length
    const cancelledCount = bookings.length - active.length

    return {
        bookings,
        upcomingCount,
        pastCount: active.length - upcomingCount,
        cancelledCount,
        isLoading,
        error,
        refresh,
        cancelBooking,
    }
}
