"use client"

import { useCallback, useEffect, useState } from "react"
import { apiFetch, readApiError } from "@/lib/api"
import { formatDuration, parseApiDate } from "@/lib/bookings"
import { getServiceLabel } from "@/lib/services"
import type { ApiBookingService } from "@/lib/services"
import type { BookingStatus } from "@/lib/bookings"
import type { ClosureReason, OpeningDay } from "@/lib/studio-availability"
import { requestAdminCancellation } from "@/hooks/useAdminBookings"

// Réponse de GET / PUT /admin/opening-hours (AdminOpeningHoursController)
interface ApiOpeningHours {
    timezone: string
    slotMinutes: number
    days: OpeningDay[]
}

/** Fermeture vue par l'admin (GET /admin/closures, AvailabilityJson::closure). Dates sans fuseau, heure du studio. */
export interface AdminClosure {
    id: string // UUID
    startAt: string // "YYYY-MM-DDTHH:mm:ss"
    endAt: string // exclu ; journées entières : lendemain du dernier jour à 00:00
    allDay: boolean
    startDate: string | null // journées entières seulement : premier et dernier jour inclus
    endDate: string | null
    reason: ClosureReason
    reasonLabel: string
    comment: string | null
    createdAt: string // "YYYY-MM-DD HH:mm:ss"
}

// Corps de POST /admin/closures
export type NewClosure =
    | { allDay: true; startDate: string; endDate?: string; reason: ClosureReason; comment?: string }
    | { allDay: false; startAt: string; endAt: string; reason: ClosureReason; comment?: string }

// Réservation confirmée qui chevauche la fermeture créée (même forme que GET /admin/bookings, sans createdAt/cancelledAt)
interface ApiConflictingBooking {
    id: number
    startAt: string // "YYYY-MM-DD HH:mm:ss"
    endAt: string
    totalTime: string | null
    status: BookingStatus
    user: { id: number | null; firstName: string | null; lastName: string | null; email: string | null }
    service: ApiBookingService
    priceCents: number | null
}

interface ApiCreatedClosure {
    closure: AdminClosure
    conflictingBookings: ApiConflictingBooking[]
}

export interface ConflictingBooking {
    id: number
    clientName: string
    email: string | null
    serviceLabel: string
    priceCents: number | null
    startAt: Date
    endAt: Date
    duration: string
    status: BookingStatus
}

export type ActionResult = { ok: true } | { ok: false; message: string }

const toConflictingBooking = (raw: ApiConflictingBooking): ConflictingBooking => {
    const fullName = [raw.user.firstName, raw.user.lastName].filter(Boolean).join(" ")
    return {
        id: raw.id,
        clientName: fullName || raw.user.email || "Client supprimé",
        email: raw.user.email,
        serviceLabel: getServiceLabel(raw.service),
        priceCents: raw.priceCents ?? null,
        startAt: parseApiDate(raw.startAt),
        endAt: parseApiDate(raw.endAt),
        duration: formatDuration(raw.totalTime),
        status: raw.status,
    }
}

const sortClosures = (closures: AdminClosure[]): AdminClosure[] =>
    [...closures].sort((a, b) => a.startAt.localeCompare(b.startAt))

/**
 * Horaires d'ouverture et fermetures exceptionnelles du studio (admin) :
 * GET/PUT /admin/opening-hours, GET/POST /admin/closures, DELETE /admin/closures/{id}.
 * Les réservations touchées par une nouvelle fermeture ne sont pas annulées par le back : elles sont exposées
 * dans `conflicts` et l'admin les annule une par une (DELETE /api/bookings/{id}).
 */
export function useStudioSchedule() {
    const [openingDays, setOpeningDays] = useState<OpeningDay[]>([])
    const [slotMinutes, setSlotMinutes] = useState(30)
    const [closures, setClosures] = useState<AdminClosure[]>([])
    const [isLoading, setIsLoading] = useState(true)
    const [error, setError] = useState<string | null>(null)
    // Réservations concernées par la dernière fermeture créée
    const [conflicts, setConflicts] = useState<{ closure: AdminClosure; bookings: ConflictingBooking[] } | null>(null)

    const refresh = useCallback(async () => {
        setIsLoading(true)
        setError(null)
        try {
            const [hoursRes, closuresRes] = await Promise.all([apiFetch("/admin/opening-hours"), apiFetch("/admin/closures")])
            if (!hoursRes.ok) {
                setError(await readApiError(hoursRes, "Impossible de charger les horaires d'ouverture."))
                return
            }
            if (!closuresRes.ok) {
                setError(await readApiError(closuresRes, "Impossible de charger les fermetures."))
                return
            }
            const hours = (await hoursRes.json()) as ApiOpeningHours
            setOpeningDays(hours.days)
            setSlotMinutes(hours.slotMinutes)
            setClosures(sortClosures((await closuresRes.json()) as AdminClosure[]))
        } catch (err) {
            console.error("Erreur lors du chargement des horaires :", err)
            setError("Impossible de charger les horaires du studio.")
        } finally {
            setIsLoading(false)
        }
    }, [])

    useEffect(() => {
        void refresh()
    }, [refresh])

    /** PUT /admin/opening-hours : la semaine complète (7 jours) ; 400 du back renvoyé tel quel. */
    const saveOpeningHours = useCallback(async (days: OpeningDay[]): Promise<ActionResult> => {
        try {
            const res = await apiFetch("/admin/opening-hours", {
                method: "PUT",
                body: JSON.stringify({
                    days: days.map(({ dayOfWeek, open, opensAt, closesAt }) => ({ dayOfWeek, open, opensAt, closesAt })),
                }),
            })
            if (!res.ok) return { ok: false, message: await readApiError(res, "Impossible d'enregistrer les horaires.") }
            const hours = (await res.json()) as ApiOpeningHours
            setOpeningDays(hours.days)
            setSlotMinutes(hours.slotMinutes)
            return { ok: true }
        } catch (err) {
            console.error("Erreur lors de l'enregistrement des horaires :", err)
            return { ok: false, message: "Impossible d'enregistrer les horaires. Réessayez." }
        }
    }, [])

    /** POST /admin/closures (201) : ajoute la fermeture et expose les réservations confirmées qu'elle chevauche. */
    const createClosure = useCallback(async (closure: NewClosure): Promise<ActionResult> => {
        try {
            const res = await apiFetch("/admin/closures", { method: "POST", body: JSON.stringify(closure) })
            if (!res.ok) return { ok: false, message: await readApiError(res, "Impossible d'ajouter la fermeture.") }
            const created = (await res.json()) as ApiCreatedClosure
            setClosures((prev) => sortClosures([...prev, created.closure]))
            setConflicts({ closure: created.closure, bookings: created.conflictingBookings.map(toConflictingBooking) })
            return { ok: true }
        } catch (err) {
            console.error("Erreur lors de l'ajout de la fermeture :", err)
            return { ok: false, message: "Impossible d'ajouter la fermeture. Réessayez." }
        }
    }, [])

    /** DELETE /admin/closures/{id} (204) : les créneaux redeviennent réservables. 404 = déjà supprimée. */
    const deleteClosure = useCallback(async (id: string): Promise<ActionResult> => {
        try {
            const res = await apiFetch(`/admin/closures/${encodeURIComponent(id)}`, { method: "DELETE" })
            if (res.status === 404) {
                setClosures((prev) => prev.filter((c) => c.id !== id))
                return { ok: false, message: await readApiError(res, "Cette fermeture n'existe plus.") }
            }
            if (!res.ok) return { ok: false, message: await readApiError(res, "Impossible de supprimer la fermeture.") }
            setClosures((prev) => prev.filter((c) => c.id !== id))
            setConflicts((prev) => (prev?.closure.id === id ? null : prev))
            return { ok: true }
        } catch (err) {
            console.error("Erreur lors de la suppression de la fermeture :", err)
            return { ok: false, message: "Impossible de supprimer la fermeture. Réessayez." }
        }
    }, [])

    /** Annule une réservation concernée par la fermeture (annulation admin existante, e-mail au client). */
    const cancelConflictingBooking = useCallback(async (id: number): Promise<ActionResult> => {
        const result = await requestAdminCancellation(id)
        if (result.outcome === "cancelled" || result.outcome === "alreadyCancelled") {
            setConflicts((prev) =>
                prev
                    ? { ...prev, bookings: prev.bookings.map((b) => (b.id === id ? { ...b, status: "cancelled" } : b)) }
                    : prev,
            )
        } else if (result.outcome === "notFound") {
            setConflicts((prev) => (prev ? { ...prev, bookings: prev.bookings.filter((b) => b.id !== id) } : prev))
        }
        return result.outcome === "cancelled" ? { ok: true } : { ok: false, message: result.message }
    }, [])

    const dismissConflicts = useCallback(() => setConflicts(null), [])

    return {
        openingDays,
        slotMinutes,
        closures,
        conflicts,
        isLoading,
        error,
        refresh,
        saveOpeningHours,
        createClosure,
        deleteClosure,
        cancelConflictingBooking,
        dismissConflicts,
    }
}
