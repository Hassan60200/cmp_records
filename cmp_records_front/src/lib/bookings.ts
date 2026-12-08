// Helpers partagés pour afficher les réservations renvoyées par le back
// (GET /api/bookings/user/{id} et GET /admin/bookings : dates "Y-m-d H:i:s" sans fuseau ; service et prix figé :
// voir ApiBookingService et getServiceLabel dans src/lib/services.ts, formatPrice dans src/lib/money.ts).

import type { ApiBookingPayment } from "@/lib/payments"

// Position dans le temps (calculée côté front à partir de endAt)
export type BookingTiming = "upcoming" | "past"

// Statut du cycle de vie renvoyé par le back (enum BookingStatus) ; "pending" = en attente du paiement de l'acompte
export type BookingStatus = "pending" | "confirmed" | "cancelled"

/**
 * Champs lus dans GET /api/bookings/{id} (ressource API Platform BookingResource, JSON). Contrairement aux listes,
 * les dates y sont en ISO 8601 avec décalage et les champs nuls sont présents explicitement (`null`).
 */
export interface ApiBookingResource {
    id: number
    status: BookingStatus
    payment: ApiBookingPayment | null
}

// Le back renvoie des dates sans fuseau : on les lit en heure locale
export const parseApiDate = (value: string): Date => new Date(value.replace(" ", "T"))

// "02:30:00" -> "2h30", "01:00:00" -> "1h", "00:30:00" -> "30 min"
export const formatDuration = (totalTime: string | null): string => {
    if (!totalTime) return "—"
    const [hours = 0, minutes = 0] = totalTime.split(":").map(Number)
    if (hours === 0) return `${minutes} min`
    return minutes === 0 ? `${hours}h` : `${hours}h${String(minutes).padStart(2, "0")}`
}

export const getBookingTiming = (endAt: Date, now: Date = new Date()): BookingTiming =>
    endAt > now ? "upcoming" : "past"

export const TIMING_BADGES: Record<BookingTiming, { label: string; className: string }> = {
    upcoming: { label: "À venir", className: "bg-green-900/50 text-green-300 border-green-700" },
    past: { label: "Passée", className: "bg-gray-800 text-gray-400 border-gray-600" },
}

export const BOOKING_STATUSES: readonly BookingStatus[] = ["confirmed", "pending", "cancelled"]

export const isBookingStatus = (value: string): value is BookingStatus =>
    (BOOKING_STATUSES as readonly string[]).includes(value)

export const BOOKING_STATUS_BADGES: Record<BookingStatus, { label: string; className: string }> = {
    confirmed: { label: "Confirmée", className: "bg-yellow-400/20 text-yellow-300 border-yellow-400/40" },
    pending: { label: "En attente d'acompte", className: "bg-orange-900/50 text-orange-300 border-orange-700" },
    cancelled: { label: "Annulée", className: "bg-red-900/50 text-red-300 border-red-700" },
}

// Même règle que le back (Booking::cancelByCustomer) : au plus tard 48 h avant le début (limite incluse)
export const CUSTOMER_CANCELLATION_NOTICE_MS = 48 * 60 * 60 * 1000

/**
 * Confort d'affichage seulement : le back reste la référence (409 sinon).
 * Les dates sont lues en heure locale du navigateur, le back raisonne en heure du studio.
 */
export const canCustomerCancel = (booking: { status: BookingStatus; startAt: Date }, now: Date = new Date()): boolean =>
    booking.status !== "cancelled" && +booking.startAt - +now >= CUSTOMER_CANCELLATION_NOTICE_MS

/** « Ajouter à mon agenda » : réservation non annulée dont la séance n'a pas encore commencé. */
export const canAddToCalendar = (booking: { status: BookingStatus; startAt: Date }, now: Date = new Date()): boolean =>
    booking.status !== "cancelled" && +booking.startAt > +now

/** À venir d'abord (la plus proche en tête), puis passées (la plus récente en tête). */
export function sortBookings<T extends { startAt: Date; timing: BookingTiming }>(bookings: T[]): T[] {
    const upcoming = bookings.filter((b) => b.timing === "upcoming").sort((a, b) => +a.startAt - +b.startAt)
    const past = bookings.filter((b) => b.timing === "past").sort((a, b) => +b.startAt - +a.startAt)
    return [...upcoming, ...past]
}

export const dateFormatter = new Intl.DateTimeFormat("fr-FR", { weekday: "short", day: "numeric", month: "short", year: "numeric" })
export const timeFormatter = new Intl.DateTimeFormat("fr-FR", { hour: "2-digit", minute: "2-digit" })
export const shortDateFormatter = new Intl.DateTimeFormat("fr-FR", { day: "2-digit", month: "2-digit", year: "numeric" })

/** Heure d'une date murale du back ("YYYY-MM-DD HH:mm:ss", heure de Paris) affichée telle quelle : "14:35". */
export const formatWallClockTime = (value: string): string => value.slice(11, 16)

/** Numéro de réservation lu dans l'URL (`?booking=42`, renvoyé par Stripe Checkout) ; null s'il est absent ou invalide. */
export function parseBookingIdParam(value: string | string[] | undefined | null): number | null {
    const raw = Array.isArray(value) ? value[0] : value
    if (!raw || !/^\d{1,9}$/.test(raw)) return null
    const id = Number(raw)
    return id > 0 ? id : null
}
