"use client"

import { useEffect, useState } from "react"
import { usePathname } from "next/navigation"
import { apiFetch } from "@/lib/api"
import type { AdminCounterKey } from "@/lib/admin-navigation"
import type { AdminStats } from "@/hooks/useAdminStats"
import { studioNow } from "@/lib/studio-availability"

/** null = compteur inconnu (chargement ou échec) : le badge n'est pas affiché. */
export type AdminCounters = Record<AdminCounterKey, number | null>

const UNKNOWN: AdminCounters = { todayBookings: null, unreadMessages: null }

/**
 * Compteurs de la barre latérale admin, rechargés à chaque changement de page.
 *
 * Une seule requête : GET /admin/stats?from=<aujourd'hui>&to=<aujourd'hui> (jour du studio, Europe/Paris).
 * - `totals.unreadMessages` : COUNT(*) des messages non lus, indépendant de la période ;
 * - `totals.confirmedBookings + totals.pendingBookings` : séances non annulées qui commencent aujourd'hui
 *   (le back rattache les réservations à leur date de séance, heure de Paris).
 * Plus léger que GET /admin/messages ou GET /admin/bookings, qui renvoient toutes les lignes.
 * Un échec ne casse rien : les compteurs restent inconnus.
 */
export function useAdminCounters(): AdminCounters {
    const pathname = usePathname()
    const [counters, setCounters] = useState<AdminCounters>(UNKNOWN)

    useEffect(() => {
        const controller = new AbortController()
        const today = studioNow().date
        const query = new URLSearchParams({ from: today, to: today }).toString()

        const load = async () => {
            try {
                const res = await apiFetch(`/admin/stats?${query}`, { signal: controller.signal })
                if (!res.ok) throw new Error(`Réponse ${res.status} de l'API`)
                const { totals } = (await res.json()) as AdminStats
                if (controller.signal.aborted) return
                setCounters({
                    todayBookings: totals.confirmedBookings + totals.pendingBookings,
                    unreadMessages: totals.unreadMessages,
                })
            } catch (err) {
                if (controller.signal.aborted) return
                console.error("Compteurs de l'espace admin indisponibles :", err)
                setCounters(UNKNOWN)
            }
        }

        void load()
        return () => controller.abort()
    }, [pathname])

    return counters
}
