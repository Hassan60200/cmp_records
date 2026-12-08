"use client"

import { useCallback, useEffect, useState } from "react"
import { apiFetch, readApiError } from "@/lib/api"
import { parseApiDate } from "@/lib/bookings"
import type { BookingStatus } from "@/lib/bookings"
import type { PaymentStatus } from "@/lib/payments"

// Réponse brute de GET /admin/payments (AdminPaymentController) ; dates "YYYY-MM-DD HH:mm:ss", heure murale de Paris
interface ApiAdminPayment {
    id: string // UUID du paiement
    status: PaymentStatus
    amountCents: number // acompte TTC
    currency: "EUR"
    createdAt: string
    expiresAt: string
    paidAt: string | null
    refundedAt: string | null
    expiredAt: string | null
    booking: {
        id: number // numéro de réservation
        status: BookingStatus
        startAt: string
        endAt: string
        priceCents: number | null // prix figé de la séance
        service: { slug: string; label: string }
    }
    customer: {
        id: number
        firstName: string
        lastName: string
        email: string // adresse anonymisée pour un compte supprimé
    }
}

export interface AdminPayment {
    id: string
    status: PaymentStatus
    amountCents: number
    createdAt: Date
    expiresAt: Date
    paidAt: Date | null
    refundedAt: Date | null
    expiredAt: Date | null
    bookingId: number
    bookingStatus: BookingStatus
    bookingStartAt: Date
    bookingEndAt: Date
    bookingPriceCents: number | null
    serviceSlug: string
    serviceLabel: string
    customerName: string
    customerEmail: string
}

const parseNullableDate = (value: string | null): Date | null => (value ? parseApiDate(value) : null)

const toAdminPayment = (raw: ApiAdminPayment): AdminPayment => {
    const fullName = [raw.customer.firstName, raw.customer.lastName].filter(Boolean).join(" ")
    return {
        id: raw.id,
        status: raw.status,
        amountCents: raw.amountCents,
        createdAt: parseApiDate(raw.createdAt),
        expiresAt: parseApiDate(raw.expiresAt),
        paidAt: parseNullableDate(raw.paidAt),
        refundedAt: parseNullableDate(raw.refundedAt),
        expiredAt: parseNullableDate(raw.expiredAt),
        bookingId: raw.booking.id,
        bookingStatus: raw.booking.status,
        bookingStartAt: parseApiDate(raw.booking.startAt),
        bookingEndAt: parseApiDate(raw.booking.endAt),
        bookingPriceCents: raw.booking.priceCents,
        serviceSlug: raw.booking.service.slug,
        serviceLabel: raw.booking.service.label,
        customerName: fullName || raw.customer.email,
        customerEmail: raw.customer.email,
    }
}

const errorMessageFor = async (res: Response): Promise<string> => {
    if (res.status === 403) return "Accès réservé aux administrateurs."
    if (res.status === 400) return readApiError(res, "Le filtre de statut est invalide.")
    return "Impossible de charger les paiements."
}

/**
 * Paiements d'acompte (GET /admin/payments[?status=…]), les plus récents d'abord. Le filtre par statut est appliqué
 * par le back ; la requête précédente est annulée si le filtre change avant la réponse.
 */
export function useAdminPayments() {
    const [status, setStatusState] = useState<PaymentStatus | null>(null)
    const [payments, setPayments] = useState<AdminPayment[]>([])
    const [isLoading, setIsLoading] = useState(true)
    const [error, setError] = useState<string | null>(null)
    const [reloadKey, setReloadKey] = useState(0)

    useEffect(() => {
        // État de chargement remis à zéro par setStatus / refresh (pas de setState synchrone dans l'effet)
        const controller = new AbortController()

        const load = async () => {
            try {
                const query = status ? `?${new URLSearchParams({ status }).toString()}` : ""
                const res = await apiFetch(`/admin/payments${query}`, { signal: controller.signal })
                if (!res.ok) {
                    const message = await errorMessageFor(res)
                    if (!controller.signal.aborted) setError(message)
                    return
                }
                const data = (await res.json()) as ApiAdminPayment[]
                if (!controller.signal.aborted) setPayments(data.map(toAdminPayment))
            } catch (err) {
                if (controller.signal.aborted) return
                console.error("Erreur lors du chargement des paiements :", err)
                setError("Impossible de charger les paiements.")
            } finally {
                if (!controller.signal.aborted) setIsLoading(false)
            }
        }

        void load()
        return () => controller.abort()
    }, [status, reloadKey])

    const startLoading = () => {
        setIsLoading(true)
        setError(null)
    }

    // Même filtre : l'effet ne serait pas relancé, l'état de chargement ne doit pas changer
    const setStatus = useCallback(
        (next: PaymentStatus | null) => {
            if (next === status) return
            startLoading()
            setStatusState(next)
        },
        [status],
    )

    const refresh = useCallback(() => {
        startLoading()
        setReloadKey((key) => key + 1)
    }, [])

    return { payments, status, setStatus, isLoading, error, refresh }
}
