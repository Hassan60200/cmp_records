// Planning du studio (admin) : types de GET /admin/planning, POST /admin/bookings et PATCH /admin/bookings/{id}/note
// (PlanningJson / AdminPlanningController côté back) et fonctions pures d'affichage.
// Toutes les dates sont des heures **murales** de Paris sans fuseau ("YYYY-MM-DDTHH:mm:ss") : manipulées comme des
// chaînes, jamais converties dans le fuseau du navigateur.

import type { BookingStatus } from "@/lib/bookings"
import { formatCents } from "@/lib/money"
import type { AdminClosure } from "@/hooks/useStudioSchedule"
import { addDays, fromMinutes, studioNow } from "@/lib/studio-availability"

/** Plage maximale acceptée par le back (PlanningPeriod::MAX_DAYS), bornes incluses. */
export const PLANNING_MAX_DAYS = 62

/** Longueur maximale de la note interne (InternalNote, comptée en caractères comme mb_strlen). */
export const INTERNAL_NOTE_MAX_LENGTH = 1000

export type BookingOrigin = "website" | "admin"

/** Statut de l'acompte d'une réservation du planning (PlanningDepositView). */
export type PlanningDepositStatus = "pending" | "paid" | "refunded" | "expired" | "due_at_studio"

export interface PlanningDeposit {
    status: PlanningDepositStatus
    amountCents: number
}

export interface PlanningCustomer {
    id: number
    firstName: string | null
    lastName: string | null
    email: string | null
    phone: string | null
    deleted: boolean
}

/** Réservation du planning (PlanningJson::booking). */
export interface PlanningBooking {
    id: number
    startAt: string // "YYYY-MM-DDTHH:mm:ss", heure murale de Paris
    endAt: string
    durationMinutes: number
    status: BookingStatus
    origin: BookingOrigin
    service: { slug: string; name: string; color: string }
    priceCents: number | null // prix figé ; null = sans tarif
    deposit: PlanningDeposit | null
    customer: PlanningCustomer
    internalNote: string | null
    createdAt: string // "YYYY-MM-DDTHH:mm:ss"
}

/** Récapitulatif d'un jour ou de la période (PlanningJson::figures), montants en centimes. */
export interface PlanningFigures {
    confirmedBookings: number
    pendingBookings: number
    cancelledBookings: number
    bookedMinutes: number
    depositsCollectedCents: number
    depositsRefundedCents: number
    depositsNetCents: number
    depositsAwaitingPaymentCents: number
    depositsDueAtStudioCents: number
    depositsOutstandingCents: number
}

export interface PlanningDay extends PlanningFigures {
    date: string // "YYYY-MM-DD"
}

/** Réponse de GET /admin/planning?from&to (bornes incluses). */
export interface AdminPlanning {
    period: { from: string; to: string; timezone: string; maxDays: number }
    bookings: PlanningBooking[]
    closures: AdminClosure[]
    days: PlanningDay[]
    totals: PlanningFigures
}

/** Corps de POST /admin/bookings (saisie manuelle par le studio). */
export interface NewStudioBooking {
    customerId: number
    service: string // slug
    startAt: string // "YYYY-MM-DDTHH:mm:00", heure murale
    endAt: string
    override: boolean
}

/** Période demandée au back : jours de Paris, bornes incluses. */
export interface PlanningRange {
    from: string
    to: string
}

// -- Libellés

export const PLANNING_STATUS_LABELS: Record<BookingStatus, string> = {
    confirmed: "Confirmée",
    pending: "En attente d'acompte",
    cancelled: "Annulée",
}

export const DEPOSIT_STATUS_LABELS: Record<PlanningDepositStatus, string> = {
    pending: "En attente de paiement en ligne",
    paid: "Payé en ligne",
    refunded: "Remboursé",
    expired: "Paiement expiré",
    due_at_studio: "À régler au studio",
}

export const ORIGIN_LABELS: Record<BookingOrigin, string> = {
    website: "Réservée sur le site",
    admin: "Saisie par le studio",
}

/** « Prénom Nom », sinon l'e-mail, sinon « Client supprimé ». */
export function customerName(customer: PlanningCustomer): string {
    const fullName = [customer.firstName, customer.lastName].filter(Boolean).join(" ").trim()
    if (fullName) return fullName
    return customer.email || (customer.deleted ? "Client supprimé" : "Client sans nom")
}

/** « 30,00 € · Payé en ligne » ; null sans acompte. */
export const formatDeposit = (deposit: PlanningDeposit | null): string | null =>
    deposit ? `${formatCents(deposit.amountCents)} · ${DEPOSIT_STATUS_LABELS[deposit.status]}` : null

/** Heure murale "HH:mm" d'une date du planning. */
export const wallTime = (dateTime: string): string => dateTime.slice(11, 16)

/** Date murale "YYYY-MM-DD" d'une date du planning. */
export const wallDate = (dateTime: string): string => dateTime.slice(0, 10)

/** « 10:00 – 12:30 » ; une fin au lendemain 00:00 s'affiche « minuit ». */
export function formatTimeRange(startAt: string, endAt: string): string {
    const end = wallDate(endAt) !== wallDate(startAt) && wallTime(endAt) === "00:00" ? "minuit" : wallTime(endAt)
    return `${wallTime(startAt)} – ${end}`
}

const longDateFormatter = new Intl.DateTimeFormat("fr-FR", {
    weekday: "long",
    day: "numeric",
    month: "long",
    year: "numeric",
    timeZone: "UTC",
})

/** "2026-12-14" → « lundi 14 décembre 2026 » (date lue en UTC : aucun décalage dû au fuseau du navigateur). */
export function formatLongDate(date: string): string {
    const [y, m, d] = date.split("-").map(Number)
    return longDateFormatter.format(new Date(Date.UTC(y, m - 1, d)))
}

/** Jour ISO (1 = lundi … 7 = dimanche) d'une date "YYYY-MM-DD", calculé en UTC (sans fuseau du navigateur). */
export function isoDayOfWeek(date: string): number {
    const [y, m, d] = date.split("-").map(Number)
    const day = new Date(Date.UTC(y, m - 1, d)).getUTCDay()
    return day === 0 ? 7 : day
}

/** Heures réservées : 750 → « 12 h 30 », 0 → « 0 h ». */
export function formatBookedHours(minutes: number): string {
    const hours = Math.floor(minutes / 60)
    const rest = minutes % 60
    return rest === 0 ? `${hours} h` : `${hours} h ${String(rest).padStart(2, "0")}`
}

// -- Dates de FullCalendar (fuseau "local" : une chaîne sans décalage garde son heure murale)

/** Date locale d'un objet Date de FullCalendar → "YYYY-MM-DD". */
export const calendarDate = (d: Date): string =>
    `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`

/** Minutes depuis minuit d'un objet Date de FullCalendar. */
export const calendarMinutes = (d: Date): number => d.getHours() * 60 + d.getMinutes()

/**
 * Période à demander au back pour une vue FullCalendar : `start` inclus, `end` **exclu** (minuit du lendemain du
 * dernier jour affiché) → `to` = veille de `end`, borne incluse côté back. Une vue mois (6 semaines, 42 jours)
 * reste sous la limite de 62 jours.
 */
export function planningRangeOfView(start: Date, end: Date): PlanningRange {
    return { from: calendarDate(start), to: addDays(calendarDate(end), -1) }
}

/** Heure courante du studio au format des dates du planning ("YYYY-MM-DDTHH:mm:00"). */
export function studioNowWallClock(now: Date = new Date()): string {
    const { date, minutes } = studioNow(now)
    return `${date}T${fromMinutes(minutes)}:00`
}

/** Séance commencée ou passée, en heure murale de Paris (comparaison de chaînes de même format). */
export const hasStarted = (booking: Pick<PlanningBooking, "startAt">, now: Date = new Date()): boolean =>
    booking.startAt.slice(0, 16) <= studioNowWallClock(now).slice(0, 16)

/**
 * Conséquence de l'annulation par le studio sur l'acompte (DELETE /api/bookings/{id}, DepositSettlement) :
 * acompte payé toujours remboursé, paiement en attente abandonné, sinon rien à rembourser.
 */
export function cancellationDepositNotice(booking: Pick<PlanningBooking, "deposit">): string {
    const { deposit } = booking
    if (deposit?.status === "paid")
        return `L'acompte payé en ligne (${formatCents(deposit.amountCents)}) sera remboursé au client.`
    if (deposit?.status === "pending")
        return "Le paiement en ligne en attente sera abandonné : aucun montant n'a été encaissé, rien à rembourser."
    if (deposit?.status === "due_at_studio")
        return "L'acompte était à régler au studio : aucun paiement en ligne, rien à rembourser."
    return "Aucun acompte encaissé en ligne : rien à rembourser."
}

/** Séances du jour à imprimer : non annulées, commençant ce jour-là (heure de Paris), triées par heure puis client. */
export function printableBookingsOfDay(bookings: PlanningBooking[], day: string): PlanningBooking[] {
    return bookings
        .filter((b) => b.status !== "cancelled" && wallDate(b.startAt) === day)
        .sort(
            (a, b) =>
                a.startAt.localeCompare(b.startAt) ||
                customerName(a.customer).localeCompare(customerName(b.customer), "fr") ||
                a.id - b.id,
        )
}

/** Nombre de caractères comme mb_strlen côté back (points de code, pas unités UTF-16). */
export const countCharacters = (value: string): number => Array.from(value).length
