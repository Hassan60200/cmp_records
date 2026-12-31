"use client"

import { useCallback, useEffect, useRef, useState } from "react"
import { apiFetch, readApiError } from "@/lib/api"
import { requestAdminCancellation } from "@/hooks/useAdminBookings"
import type { AdminPlanning, NewStudioBooking, PlanningBooking, PlanningRange } from "@/lib/planning"

export type PlanningActionResult = { ok: true; message?: string } | { ok: false; message: string }

/** Réponse 201 de POST /admin/bookings : message + réservation au format du planning. */
type ApiCreatedStudioBooking = PlanningBooking & { message: string }

const rangeKey = (range: PlanningRange): string => `${range.from}/${range.to}`

async function loadErrorMessage(res: Response): Promise<string> {
    if (res.status === 403) return readApiError(res, "Accès réservé aux administrateurs.")
    if (res.status === 400) return readApiError(res, "Période du planning invalide.")
    return "Impossible de charger le planning."
}

/** Message lisible d'un échec de POST /admin/bookings (400 règles, 404 client, 409 chevauchement, 503 verrou). */
async function createErrorMessage(res: Response): Promise<string> {
    switch (res.status) {
        case 400:
            return readApiError(res, "Réservation refusée : vérifiez le service, les horaires et la durée.")
        case 404:
            return readApiError(res, "Ce client n'existe pas ou son compte a été supprimé.")
        case 409:
            return `${await readApiError(res, "Ce créneau chevauche une autre réservation.")} La case « Hors horaires » ne lève pas cette règle : choisissez un autre créneau ou annulez d'abord la séance en place.`
        case 503:
            return readApiError(res, "Le planning est momentanément indisponible. Réessayez dans quelques secondes.")
        case 403:
            return readApiError(res, "Accès réservé aux administrateurs.")
        default:
            return "Impossible d'enregistrer la réservation. Réessayez."
    }
}

/**
 * Planning du studio (admin) : GET /admin/planning?from&to (bornes incluses, 62 jours au plus), rechargé à chaque
 * changement de période du calendrier, plus les actions de la page (note interne, annulation, saisie manuelle).
 *
 * Courses : chaque chargement a son AbortController, annulé dès qu'une autre période (ou un rechargement) est
 * demandée ; une réponse arrivée après l'annulation est ignorée. Une période identique à la période courante
 * ne relance pas de requête (FullCalendar rappelle `datesSet` quand ses options changent).
 * Les données de la période précédente restent affichées pendant le chargement de la suivante.
 */
export function useAdminPlanning() {
    const [range, setRange] = useState<PlanningRange | null>(null)
    const [reloadKey, setReloadKey] = useState(0)
    const [planning, setPlanning] = useState<AdminPlanning | null>(null)
    const [isLoading, setIsLoading] = useState(false)
    const [error, setError] = useState<string | null>(null)
    const currentKey = useRef<string | null>(null)

    /** Période affichée par le calendrier (datesSet) ; sans effet si elle n'a pas changé. */
    const requestRange = useCallback((next: PlanningRange) => {
        const key = rangeKey(next)
        if (currentKey.current === key) return
        currentKey.current = key
        setIsLoading(true)
        setError(null)
        setRange(next)
    }, [])

    /** Recharge la période courante (après une action ou sur « Réessayer »). */
    const reload = useCallback(() => {
        setIsLoading(true)
        setError(null)
        setReloadKey((key) => key + 1)
    }, [])

    useEffect(() => {
        if (!range) return
        const controller = new AbortController()
        const query = new URLSearchParams({ from: range.from, to: range.to }).toString()

        const load = async () => {
            try {
                const res = await apiFetch(`/admin/planning?${query}`, { signal: controller.signal })
                if (controller.signal.aborted) return
                if (!res.ok) {
                    const message = await loadErrorMessage(res)
                    if (!controller.signal.aborted) setError(message)
                    return
                }
                const data = (await res.json()) as AdminPlanning
                if (controller.signal.aborted) return
                setPlanning(data)
                setError(null)
            } catch (err) {
                if (controller.signal.aborted) return
                console.error("Erreur lors du chargement du planning :", err)
                setError("Impossible de charger le planning. Vérifiez votre connexion et réessayez.")
            } finally {
                if (!controller.signal.aborted) setIsLoading(false)
            }
        }

        void load()
        return () => controller.abort()
    }, [range, reloadKey])

    /** PATCH /admin/bookings/{id}/note : chaîne vide ou null = effacement ; la réservation est mise à jour localement. */
    const saveNote = useCallback(async (id: number, note: string | null): Promise<PlanningActionResult> => {
        try {
            const res = await apiFetch(`/admin/bookings/${id}/note`, { method: "PATCH", body: JSON.stringify({ note }) })
            if (!res.ok) {
                if (res.status === 404) return { ok: false, message: "Cette réservation n'existe plus." }
                if (res.status === 400) return { ok: false, message: await readApiError(res, "Note refusée.") }
                return { ok: false, message: await readApiError(res, "Impossible d'enregistrer la note. Réessayez.") }
            }
            const saved = (await res.json()) as { id: number; internalNote: string | null }
            setPlanning((prev) =>
                prev
                    ? {
                          ...prev,
                          bookings: prev.bookings.map((b) => (b.id === saved.id ? { ...b, internalNote: saved.internalNote } : b)),
                      }
                    : prev,
            )
            return { ok: true }
        } catch (err) {
            console.error("Erreur lors de l'enregistrement de la note :", err)
            return { ok: false, message: "Impossible d'enregistrer la note. Vérifiez votre connexion et réessayez." }
        }
    }, [])

    /** Annulation par le studio (DELETE /api/bookings/{id}) puis rechargement du planning. */
    const cancelBooking = useCallback(
        async (id: number): Promise<PlanningActionResult> => {
            const result = await requestAdminCancellation(id)
            if (result.outcome !== "error") reload()
            return result.outcome === "cancelled" ? { ok: true } : { ok: false, message: result.message }
        },
        [reload],
    )

    /** Saisie manuelle (POST /admin/bookings, confirmée d'emblée) puis rechargement du planning. */
    const createBooking = useCallback(
        async (input: NewStudioBooking): Promise<PlanningActionResult> => {
            try {
                const res = await apiFetch("/admin/bookings", { method: "POST", body: JSON.stringify(input) })
                if (!res.ok) return { ok: false, message: await createErrorMessage(res) }
                const created = (await res.json()) as ApiCreatedStudioBooking
                reload()
                return { ok: true, message: `${created.message} (réservation n° ${created.id})` }
            } catch (err) {
                console.error("Erreur lors de la saisie de la réservation :", err)
                return { ok: false, message: "Impossible d'enregistrer la réservation. Vérifiez votre connexion et réessayez." }
            }
        },
        [reload],
    )

    return { range, planning, isLoading, error, requestRange, reload, saveNote, cancelBooking, createBooking }
}
