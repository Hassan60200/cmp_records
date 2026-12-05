"use client"

import { useCallback, useEffect, useState } from "react"
import { apiFetch, readApiError } from "@/lib/api"

// Réponse brute de GET /admin/stats (AdminStatsController, contexte Reporting)
export type StatsServiceKey = "recording" | "mixing" | "production"

export interface AdminStatsTotals {
    confirmedBookings: number
    cancelledBookings: number
    pendingBookings: number
    cancellationRate: number // pourcentage arrondi à 0,1
    bookedHours: number
    newCustomers: number
    unreadMessages: number
    revenue: number | null // toujours null : pas encore de prix dans le modèle
}

export interface AdminStatsMonth {
    month: string // "YYYY-MM"
    confirmedBookings: number
    cancelledBookings: number
    newCustomers: number
    bookedHours: number
    revenue: number | null
}

export interface AdminStatsService {
    service: StatsServiceKey
    confirmedBookings: number
    bookedHours: number
}

export interface AdminStatsUpcomingBooking {
    id: number
    startAt: string // "YYYY-MM-DD HH:mm:ss", heure locale du studio, sans fuseau
    endAt: string
    service: StatsServiceKey
    customerName: string
}

export interface AdminStatsPopularSlot {
    dayOfWeek: number // 1 = lundi … 7 = dimanche
    startHour: number
    endHour: number
    confirmedBookings: number
}

export interface AdminStats {
    period: { from: string; to: string; timezone: string } // dates "YYYY-MM-DD", bornes incluses
    totals: AdminStatsTotals
    monthly: AdminStatsMonth[]
    services: AdminStatsService[]
    upcomingBookings: AdminStatsUpcomingBooking[] // 5 au plus, indépendant de la période
    popularSlots: AdminStatsPopularSlot[] // 5 au plus
}

export const STATS_PERIOD_MONTHS = [3, 6, 12] as const
export type StatsPeriodMonths = (typeof STATS_PERIOD_MONTHS)[number]

const DEFAULT_PERIOD_MONTHS: StatsPeriodMonths = 6

// Date locale "YYYY-MM-DD" (pas toISOString, qui passe en UTC et peut décaler d'un jour)
const formatLocalDate = (date: Date): string =>
    [date.getFullYear(), String(date.getMonth() + 1).padStart(2, "0"), String(date.getDate()).padStart(2, "0")].join("-")

/**
 * Query string de la période : du 1er du mois M-(n-1) au dernier jour du mois courant.
 * 6 mois = valeur par défaut du back : aucun paramètre.
 */
export const getStatsQuery = (months: StatsPeriodMonths, now: Date = new Date()): string => {
    if (months === DEFAULT_PERIOD_MONTHS) return ""
    const from = new Date(now.getFullYear(), now.getMonth() - (months - 1), 1)
    const to = new Date(now.getFullYear(), now.getMonth() + 1, 0)
    return `?${new URLSearchParams({ from: formatLocalDate(from), to: formatLocalDate(to) }).toString()}`
}

const errorMessageFor = async (res: Response): Promise<string> => {
    if (res.status === 401) return "Votre session a expiré, veuillez vous reconnecter."
    if (res.status === 403) return "Accès réservé aux administrateurs."
    if (res.status === 400) return readApiError(res, "La période demandée est invalide.")
    return "Impossible de charger les statistiques."
}

/** Statistiques du tableau de bord admin pour les n derniers mois (mois courant inclus). */
export function useAdminStats() {
    const [months, setMonths] = useState<StatsPeriodMonths>(DEFAULT_PERIOD_MONTHS)
    const [stats, setStats] = useState<AdminStats | null>(null)
    const [isLoading, setIsLoading] = useState(true)
    const [error, setError] = useState<string | null>(null)
    const [reloadKey, setReloadKey] = useState(0)

    useEffect(() => {
        // Annule la requête précédente si la période change avant la réponse
        const controller = new AbortController()
        setIsLoading(true)
        setError(null)

        const load = async () => {
            try {
                const res = await apiFetch(`/admin/stats${getStatsQuery(months)}`, { signal: controller.signal })
                if (!res.ok) {
                    const message = await errorMessageFor(res)
                    if (!controller.signal.aborted) setError(message)
                    return
                }
                const data = (await res.json()) as AdminStats
                if (!controller.signal.aborted) setStats(data)
            } catch (err) {
                if (controller.signal.aborted) return
                console.error("Erreur lors du chargement des statistiques :", err)
                setError("Impossible de charger les statistiques.")
            } finally {
                if (!controller.signal.aborted) setIsLoading(false)
            }
        }

        void load()
        return () => controller.abort()
    }, [months, reloadKey])

    const refresh = useCallback(() => setReloadKey((key) => key + 1), [])

    return { stats, months, setMonths, isLoading, error, refresh }
}
