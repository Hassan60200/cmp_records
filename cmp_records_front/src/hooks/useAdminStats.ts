"use client"

import { useCallback, useEffect, useState } from "react"
import { apiFetch, readApiError } from "@/lib/api"
import { studioNow } from "@/lib/studio-availability"

// Réponse brute de GET /admin/stats (AdminStatsController, contexte Reporting)

/**
 * Chiffre d'affaires des réservations **confirmées** (prix figés à la réservation), présent dans les totaux, chaque
 * mois et chaque service. `revenueCents` (entier exact) est la référence pour l'affichage ; `revenue` (euros arrondis
 * à 0,01, toujours un nombre) n'est gardé que pour les graphiques. Les confirmées sans tarif (prix null) sont exclues
 * du chiffre d'affaires et comptées dans `unpricedBookings`.
 */
export interface AdminStatsRevenue {
    revenue: number
    revenueCents: number
    unpricedBookings: number
}

/**
 * Acomptes payés en ligne (totaux et chaque mois, pas par service), rattachés au mois de la séance :
 * `depositsCollectedCents` = payés (y compris remboursés ensuite), `depositsRefundedCents` = remboursés,
 * `depositsNetCents` = différence. Indépendants du chiffre d'affaires (prix figés des confirmées).
 */
export interface AdminStatsDeposits {
    depositsCollectedCents: number
    depositsRefundedCents: number
    depositsNetCents: number
}

export interface AdminStatsTotals extends AdminStatsRevenue, AdminStatsDeposits {
    confirmedBookings: number
    cancelledBookings: number
    pendingBookings: number // en attente d'acompte, exclues de tous les autres chiffres
    unpaidExpiredBookings: number // annulées faute de paiement de l'acompte (ni annulation, ni taux d'annulation)
    cancellationRate: number // pourcentage arrondi à 0,1
    bookedHours: number
    newCustomers: number
    unreadMessages: number
}

export interface AdminStatsMonth extends AdminStatsRevenue, AdminStatsDeposits {
    month: string // "YYYY-MM"
    confirmedBookings: number
    cancelledBookings: number
    newCustomers: number
    bookedHours: number
}

/** Services actifs (même à 0) et inactifs ayant des réservations confirmées sur la période, dans l'ordre du catalogue. */
export interface AdminStatsService extends AdminStatsRevenue {
    service: string // slug
    name: string // nom actuel
    active: boolean
    confirmedBookings: number
    bookedHours: number
}

export interface AdminStatsUpcomingBooking {
    id: number
    startAt: string // "YYYY-MM-DD HH:mm:ss", heure locale du studio, sans fuseau
    endAt: string
    service: string // slug
    serviceName: string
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

/** Périodes proposées, en mois calendaires mois courant inclus : 1 = mois en cours seulement. */
export const STATS_PERIOD_MONTHS = [1, 3, 6, 12] as const
export type StatsPeriodMonths = (typeof STATS_PERIOD_MONTHS)[number]

export const statsPeriodLabel = (months: StatsPeriodMonths): string => (months === 1 ? "Mois en cours" : `${months} mois`)

const DEFAULT_PERIOD_MONTHS: StatsPeriodMonths = 6

const pad2 = (n: number): string => String(n).padStart(2, "0")

/**
 * Bornes "YYYY-MM-DD" (incluses) : du 1er du mois M-(n-1) au dernier jour du mois M, M = mois courant **à Paris**
 * (`studioNow()`, jamais le fuseau du navigateur ni toISOString). Calcul sur l'année et le mois seulement : aucun
 * objet Date n'est converti. 12 mois tiennent dans la limite du back (fin strictement avant début + 1 an).
 */
export const getStatsPeriod = (months: StatsPeriodMonths, now: Date = new Date()): { from: string; to: string } => {
    const [year, month] = studioNow(now).date.split("-").map(Number) // month : 1 à 12
    const startIndex = year * 12 + (month - 1) - (months - 1)
    const fromYear = Math.floor(startIndex / 12)
    const fromMonth = (startIndex % 12) + 1
    // Jour 0 du mois suivant = dernier jour du mois (calcul en UTC pour ne dépendre d'aucun fuseau)
    const lastDay = new Date(Date.UTC(year, month, 0)).getUTCDate()
    return { from: `${fromYear}-${pad2(fromMonth)}-01`, to: `${year}-${pad2(month)}-${pad2(lastDay)}` }
}

/** Query string de la période ; 6 mois = valeur par défaut du back : aucun paramètre. */
export const getStatsQuery = (months: StatsPeriodMonths, now: Date = new Date()): string => {
    if (months === DEFAULT_PERIOD_MONTHS) return ""
    return `?${new URLSearchParams(getStatsPeriod(months, now)).toString()}`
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
