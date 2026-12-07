// Helpers partagés pour afficher les réservations renvoyées par le back
// (GET /api/bookings/user/{id} et GET /admin/bookings : dates "Y-m-d H:i:s" sans fuseau, service = nom du cas de l'enum).

export type ServiceKey = "RECORDING" | "MIXING" | "PRODUCTION"

// Position dans le temps (calculée côté front à partir de endAt)
export type BookingTiming = "upcoming" | "past"

// Statut du cycle de vie renvoyé par le back (enum BookingStatus) ; "pending" n'est pas produit aujourd'hui
export type BookingStatus = "pending" | "confirmed" | "cancelled"

// Mêmes libellés que ServiceCatalog côté back
const SERVICE_LABELS: Record<ServiceKey, string> = {
    RECORDING: "Enregistrement",
    MIXING: "Mixage & Mastering",
    PRODUCTION: "Production",
}

export const getServiceLabel = (service: string): string =>
    SERVICE_LABELS[service as ServiceKey] ?? service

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
    pending: { label: "En attente", className: "bg-orange-900/50 text-orange-300 border-orange-700" },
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
