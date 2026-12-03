// Helpers partagés pour afficher les réservations renvoyées par le back
// (GET /api/bookings/user/{id} et GET /admin/bookings : dates "Y-m-d H:i:s" sans fuseau, service = nom du cas de l'enum).

export type ServiceKey = "RECORDING" | "MIXING" | "PRODUCTION"

export type BookingStatus = "upcoming" | "past"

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

export const getBookingStatus = (endAt: Date, now: Date = new Date()): BookingStatus =>
    endAt > now ? "upcoming" : "past"

export const STATUS_BADGES: Record<BookingStatus, { label: string; className: string }> = {
    upcoming: { label: "À venir", className: "bg-green-900/50 text-green-300 border-green-700" },
    past: { label: "Passée", className: "bg-gray-800 text-gray-400 border-gray-600" },
}

/** À venir d'abord (la plus proche en tête), puis passées (la plus récente en tête). */
export function sortBookings<T extends { startAt: Date; status: BookingStatus }>(bookings: T[]): T[] {
    const upcoming = bookings.filter((b) => b.status === "upcoming").sort((a, b) => +a.startAt - +b.startAt)
    const past = bookings.filter((b) => b.status === "past").sort((a, b) => +b.startAt - +a.startAt)
    return [...upcoming, ...past]
}

export const dateFormatter = new Intl.DateTimeFormat("fr-FR", { weekday: "short", day: "numeric", month: "short", year: "numeric" })
export const timeFormatter = new Intl.DateTimeFormat("fr-FR", { hour: "2-digit", minute: "2-digit" })
export const shortDateFormatter = new Intl.DateTimeFormat("fr-FR", { day: "2-digit", month: "2-digit", year: "numeric" })
