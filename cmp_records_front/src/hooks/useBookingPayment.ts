"use client"

import { useCallback, useEffect, useState } from "react"
import { apiFetch } from "@/lib/api"
import type { ApiBookingResource, BookingStatus } from "@/lib/bookings"
import { resumablePaymentUrl, toBookingPayment } from "@/lib/payments"
import type { BookingPayment } from "@/lib/payments"

export type BookingPaymentState =
    | { phase: "idle" } // pas de réservation à lire (numéro absent, visiteur non connecté)
    | { phase: "loading" }
    | { phase: "ready"; status: BookingStatus; payment: BookingPayment | null }
    | { phase: "error"; message: string }

/**
 * Réservation et acompte lus une fois par GET /api/bookings/{id} (propriétaire ou admin), pour la page de retour
 * « paiement abandonné ». `enabled` = false (visiteur non connecté) : aucun appel. Requête annulée au démontage.
 */
export function useBookingPayment(bookingId: number | null, enabled: boolean) {
    const [state, setState] = useState<BookingPaymentState>({ phase: "idle" })

    useEffect(() => {
        if (bookingId === null || !enabled) return
        const controller = new AbortController()
        const load = async () => {
            setState({ phase: "loading" })
            try {
                const res = await apiFetch(`/api/bookings/${bookingId}`, { signal: controller.signal })
                if (controller.signal.aborted) return
                if (res.status === 403 || res.status === 404) {
                    setState({ phase: "error", message: "Cette réservation est introuvable dans votre compte." })
                    return
                }
                if (!res.ok) throw new Error(`HTTP ${res.status}`)
                const data = (await res.json()) as ApiBookingResource
                if (controller.signal.aborted) return
                setState({ phase: "ready", status: data.status, payment: toBookingPayment(data.payment) })
            } catch (err) {
                if (controller.signal.aborted) return
                console.error("Erreur de lecture de la réservation :", err)
                setState({ phase: "error", message: "Impossible de lire l'état de votre réservation pour le moment." })
            }
        }
        void load()
        return () => controller.abort()
    }, [bookingId, enabled])

    /** Retour sur la page Stripe Checkout si le paiement est toujours valide au moment du clic ; false sinon. */
    const resume = useCallback((): boolean => {
        const url = state.phase === "ready" ? resumablePaymentUrl(state.payment) : null
        if (!url) return false
        window.location.assign(url)
        return true
    }, [state])

    return { state, resume }
}
