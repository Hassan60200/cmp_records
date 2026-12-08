// Paiements d'acompte (Stripe) tels que renvoyés par le back (enum PaymentStatus, GET /admin/payments, clé `payment`
// des réservations).

import { isTrustedCheckoutUrl } from "@/lib/deposit"
import { STUDIO_TIMEZONE, studioNow } from "@/lib/studio-availability"

export type PaymentStatus = "pending" | "paid" | "refunded" | "expired"

export const PAYMENT_STATUSES: readonly PaymentStatus[] = ["paid", "pending", "refunded", "expired"]

export const isPaymentStatus = (value: string): value is PaymentStatus =>
    (PAYMENT_STATUSES as readonly string[]).includes(value)

/** Libellés (badge d'une ligne) et libellés de filtre (pluriel). */
export const PAYMENT_STATUS_BADGES: Record<PaymentStatus, { label: string; filterLabel: string; className: string }> = {
    paid: { label: "Payé", filterLabel: "Payés", className: "bg-green-900/50 text-green-300 border-green-700" },
    pending: { label: "En attente", filterLabel: "En attente", className: "bg-orange-900/50 text-orange-300 border-orange-700" },
    refunded: { label: "Remboursé", filterLabel: "Remboursés", className: "bg-blue-900/50 text-blue-300 border-blue-700" },
    expired: { label: "Expiré", filterLabel: "Expirés", className: "bg-gray-800 text-gray-400 border-gray-600" },
}

/**
 * Acompte d'une réservation (clé `payment`, null sans acompte) dans GET /api/bookings/user/{id} (dates
 * "YYYY-MM-DD HH:mm:ss", heure murale de Paris) et GET /api/bookings/{id} (ISO 8601 avec décalage). Champs nuls
 * renvoyés explicitement. `paymentUrl` n'est non nul que tant que le paiement est en attente et non échu (contrôle
 * du back au moment de la requête).
 */
export interface ApiBookingPayment {
    status: PaymentStatus
    amountCents: number
    expiresAt: string
    paidAt: string | null
    refundedAt: string | null
    paymentUrl: string | null
}

/** Acompte normalisé pour l'affichage : dates en heure murale de Paris "YYYY-MM-DD HH:mm:ss". */
export interface BookingPayment {
    status: PaymentStatus
    amountCents: number
    expiresAt: string
    paidAt: string | null
    refundedAt: string | null
    /** URL Stripe Checkout validée par isTrustedCheckoutUrl, sinon null. */
    paymentUrl: string | null
}

const WALL_CLOCK_PATTERN = /^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(:\d{2})?$/
const OFFSET_PATTERN = /(Z|[+-]\d{2}:?\d{2})$/

const studioWallClockFormatter = new Intl.DateTimeFormat("en-CA", {
    timeZone: STUDIO_TIMEZONE,
    year: "numeric",
    month: "2-digit",
    day: "2-digit",
    hour: "2-digit",
    minute: "2-digit",
    second: "2-digit",
    hourCycle: "h23",
})

/**
 * Date du back ramenée à l'heure murale de Paris "YYYY-MM-DD HH:mm:ss" : une chaîne sans fuseau est déjà en heure
 * de Paris (gardée telle quelle) ; une date ISO avec décalage est convertie vers Europe/Paris (jamais le fuseau du
 * navigateur). null si la valeur est absente ou illisible.
 */
export function toStudioWallClock(value: string | null | undefined): string | null {
    if (!value) return null
    if (WALL_CLOCK_PATTERN.test(value)) {
        const normalized = value.replace("T", " ")
        return normalized.length === 16 ? `${normalized}:00` : normalized
    }
    if (!OFFSET_PATTERN.test(value)) return null
    const date = new Date(value)
    if (Number.isNaN(date.getTime())) return null
    const parts = studioWallClockFormatter.formatToParts(date)
    const get = (type: Intl.DateTimeFormatPartTypes) => parts.find((p) => p.type === type)?.value ?? "00"
    return `${get("year")}-${get("month")}-${get("day")} ${get("hour")}:${get("minute")}:${get("second")}`
}

/** Acompte reçu du back → forme d'affichage ; null sans acompte ou si la réponse est inexploitable. */
export function toBookingPayment(raw: ApiBookingPayment | null | undefined): BookingPayment | null {
    if (!raw || !isPaymentStatus(raw.status) || !Number.isSafeInteger(raw.amountCents)) return null
    const expiresAt = toStudioWallClock(raw.expiresAt)
    if (expiresAt === null) return null
    return {
        status: raw.status,
        amountCents: raw.amountCents,
        expiresAt,
        paidAt: toStudioWallClock(raw.paidAt),
        refundedAt: toStudioWallClock(raw.refundedAt),
        paymentUrl: isTrustedCheckoutUrl(raw.paymentUrl) ? raw.paymentUrl : null,
    }
}

/** Échéance dépassée ? Comparaison des heures murales de Paris, à la minute (jamais le fuseau du navigateur). */
export function isPaymentExpired(expiresAt: string, now: Date = new Date()): boolean {
    const { date, minutes } = studioNow(now)
    const nowWallClock = `${date} ${String(Math.floor(minutes / 60)).padStart(2, "0")}:${String(minutes % 60).padStart(2, "0")}`
    return expiresAt.slice(0, 16) <= nowWallClock
}

/** URL de paiement encore utilisable à l'instant `now` (paiement en attente, URL de confiance, échéance non atteinte). */
export const resumablePaymentUrl = (payment: BookingPayment | null, now: Date = new Date()): string | null =>
    payment && payment.status === "pending" && payment.paymentUrl && !isPaymentExpired(payment.expiresAt, now)
        ? payment.paymentUrl
        : null

/** "08/12/2026 à 17:13" depuis une heure murale "YYYY-MM-DD HH:mm:ss" (affichée telle quelle, heure de Paris). */
export function formatWallClockDateTime(value: string): string {
    const [date = "", time = ""] = value.split(" ")
    const [year, month, day] = date.split("-")
    return `${day}/${month}/${year} à ${time.slice(0, 5)}`
}
