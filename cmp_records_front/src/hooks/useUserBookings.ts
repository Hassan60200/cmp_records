"use client"

import { useCallback, useEffect, useState } from "react"
import { apiFetch } from "@/lib/api"
import { formatDuration, getBookingStatus, getServiceLabel, parseApiDate, sortBookings } from "@/lib/bookings"
import type { BookingStatus, ServiceKey } from "@/lib/bookings"

// Réponse brute de GET /api/bookings/user/{userId} (BookingController::listForUser)
interface ApiUserBooking {
    id: number
    startAt: string // "YYYY-MM-DD HH:mm:ss"
    endAt: string
    totalTime: string // "HH:mm:ss"
    createdAt: string
    updatedAt: string | null
    service: { name: ServiceKey } // nom du cas de l'enum ServiceType
}

export interface UserBooking {
    id: number
    service: ServiceKey
    serviceLabel: string
    startAt: Date
    endAt: Date
    duration: string // "2h", "1h30"
    createdAt: Date
    status: BookingStatus
}

const toUserBooking = (raw: ApiUserBooking, now: Date): UserBooking => {
    const endAt = parseApiDate(raw.endAt)
    return {
        id: raw.id,
        service: raw.service.name,
        serviceLabel: getServiceLabel(raw.service.name),
        startAt: parseApiDate(raw.startAt),
        endAt,
        duration: formatDuration(raw.totalTime),
        createdAt: parseApiDate(raw.createdAt),
        status: getBookingStatus(endAt, now),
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

    const upcomingCount = bookings.filter((b) => b.status === "upcoming").length

    return { bookings, upcomingCount, isLoading, error, refresh }
}
