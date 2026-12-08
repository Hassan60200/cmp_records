"use client"

import { useCallback, useEffect, useState } from "react"
import { apiFetch } from "@/lib/api"
import type { ApiBookingResource } from "@/lib/bookings"
import { toBookingPayment } from "@/lib/payments"
import type { BookingPayment } from "@/lib/payments"

/** Intervalle entre deux lectures du statut, et durée au-delà de laquelle on cesse d'attendre. */
export const CONFIRMATION_POLL_INTERVAL_MS = 2500
export const CONFIRMATION_POLL_TIMEOUT_MS = 60_000

export type ConfirmationState =
    | { phase: "checking" } // paiement reçu par Stripe, confirmation (webhook) attendue
    | { phase: "confirmed"; payment: BookingPayment | null }
    | { phase: "cancelled"; payment: BookingPayment | null } // délai de paiement dépassé ou réservation annulée entre-temps
    | { phase: "slow" } // toujours en attente après CONFIRMATION_POLL_TIMEOUT_MS
    | { phase: "error"; message: string } // réservation introuvable ou d'un autre compte

/**
 * Suit une réservation après le retour de Stripe Checkout jusqu'à sa confirmation par le back (webhook
 * `checkout.session.completed`) : GET /api/bookings/{id} toutes les 2,5 s, arrêt sur `confirmed` ou `cancelled`
 * (avec l'acompte `payment` : payé, remboursé, expiré), ou après 60 s (`slow`). Les champs nuls explicites de la
 * ressource sont tolérés. Les erreurs réseau passagères sont ignorées jusqu'au délai ; un 401 est géré par apiFetch
 * (redirection vers /login). Minuteries et requête en cours annulées au démontage.
 */
export function useBookingConfirmation(bookingId: number | null) {
    const [state, setState] = useState<ConfirmationState>({ phase: "checking" })
    const [attempt, setAttempt] = useState(0)

    useEffect(() => {
        if (bookingId === null) return
        const controller = new AbortController()
        const deadline = Date.now() + CONFIRMATION_POLL_TIMEOUT_MS
        let timer: ReturnType<typeof setTimeout> | null = null

        const poll = async () => {
            try {
                const res = await apiFetch(`/api/bookings/${bookingId}`, { signal: controller.signal })
                if (controller.signal.aborted) return
                if (res.status === 403 || res.status === 404) {
                    setState({ phase: "error", message: "Cette réservation est introuvable dans votre compte." })
                    return
                }
                if (res.ok) {
                    const data = (await res.json()) as ApiBookingResource
                    if (controller.signal.aborted) return
                    if (data.status === "confirmed" || data.status === "cancelled") {
                        setState({ phase: data.status, payment: toBookingPayment(data.payment) })
                        return
                    }
                }
            } catch (err) {
                if (controller.signal.aborted) return
                console.error("Erreur de lecture du statut de la réservation :", err)
            }
            if (Date.now() >= deadline) {
                setState({ phase: "slow" })
                return
            }
            timer = setTimeout(() => void poll(), CONFIRMATION_POLL_INTERVAL_MS)
        }

        void poll()
        return () => {
            controller.abort()
            if (timer !== null) clearTimeout(timer)
        }
    }, [bookingId, attempt])

    /** Relance une période d'attente (bouton « Vérifier à nouveau » après le délai). */
    const retry = useCallback(() => {
        setState({ phase: "checking" })
        setAttempt((n) => n + 1)
    }, [])

    return { state, retry }
}
