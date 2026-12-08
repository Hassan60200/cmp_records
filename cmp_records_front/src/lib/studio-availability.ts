// Horaires et fermetures du studio (GET /api/booking/availability, /admin/opening-hours, /admin/closures).
// Toutes les dates et heures sont des heures **murales** du studio (Europe/Paris), sans fuseau : on les manipule
// comme des chaînes et des minutes depuis minuit, jamais via toISOString() ni le fuseau du navigateur.

export const STUDIO_TIMEZONE = "Europe/Paris"

export type ClosureReason = "vacation" | "public_holiday" | "maintenance" | "private_event" | "other"

// Mêmes libellés que ClosureReason::label() côté back
export const CLOSURE_REASON_LABELS: Record<ClosureReason, string> = {
    vacation: "Congés",
    public_holiday: "Jour férié",
    maintenance: "Maintenance",
    private_event: "Événement privé",
    other: "Autre",
}

export const CLOSURE_REASONS = Object.keys(CLOSURE_REASON_LABELS) as ClosureReason[]

/** Jour de la semaine type. dayOfWeek ISO (1 = lundi … 7 = dimanche) ; heures "HH:mm", closesAt peut valoir "24:00". */
export interface OpeningDay {
    dayOfWeek: number
    day: string // "lundi", ...
    open: boolean
    opensAt: string
    closesAt: string
}

export interface AvailabilityDay {
    date: string // "YYYY-MM-DD"
    dayOfWeek: number
    open: boolean
    opensAt: string
    closesAt: string
}

/** Fermeture exceptionnelle, intervalle [startAt, endAt[ en "YYYY-MM-DDTHH:mm:ss". */
export interface PublicClosure {
    startAt: string
    endAt: string
    allDay: boolean
    reason: ClosureReason
    reasonLabel: string
}

/** Réponse de GET /api/booking/availability */
export interface StudioAvailability {
    period: { from: string; to: string; timezone: string }
    slotMinutes: number
    openingHours: OpeningDay[]
    days: AvailabilityDay[]
    closures: PublicClosure[]
}

export interface MinuteInterval {
    start: number
    end: number
}

export const MINUTES_PER_DAY = 24 * 60

// -- Heures "HH:mm" <-> minutes depuis minuit
export const toMinutes = (hhmm: string): number => {
    const [h, m] = hhmm.split(":").map(Number)
    return h * 60 + m
}

export const fromMinutes = (min: number): string => {
    const h = Math.floor(min / 60)
    const m = min % 60
    return `${String(h).padStart(2, "0")}:${String(m).padStart(2, "0")}`
}

/** "24:00" s'affiche "00:00 (minuit)". */
export const formatTimeLabel = (hhmm: string): string => (hhmm === "24:00" ? "00:00 (minuit)" : hhmm)

// -- Dates "YYYY-MM-DD" (calcul en UTC pour ne dépendre ni du fuseau ni des changements d'heure du navigateur)
const dayNumber = (date: string): number => {
    const [y, m, d] = date.split("-").map(Number)
    return Date.UTC(y, m - 1, d) / 86_400_000
}

export const addDays = (date: string, days: number): string =>
    new Date((dayNumber(date) + days) * 86_400_000).toISOString().slice(0, 10)

/**
 * Minutes écoulées entre `day` 00:00 et `dateTime` ("YYYY-MM-DDTHH:mm[:ss]" ou "YYYY-MM-DD HH:mm:ss"),
 * négatif si avant le jour, au-delà de 1440 si après.
 */
export const minutesFromDayStart = (dateTime: string, day: string): number => {
    const date = dateTime.slice(0, 10)
    const time = dateTime.slice(11, 16) || "00:00"
    return (dayNumber(date) - dayNumber(day)) * MINUTES_PER_DAY + toMinutes(time)
}

/** Parties d'intervalles qui tombent dans `day`, en minutes depuis minuit (bornées à [0, 1440]). */
export const intervalsForDay = (ranges: { startAt: string; endAt: string }[], day: string): MinuteInterval[] =>
    ranges
        .map((r) => ({
            start: Math.max(0, minutesFromDayStart(r.startAt, day)),
            end: Math.min(MINUTES_PER_DAY, minutesFromDayStart(r.endAt, day)),
        }))
        .filter((i) => i.start < i.end)

/** Date et heure à envoyer à l'API ("YYYY-MM-DDTHH:mm:00", sans fuseau) ; 24:00 devient le lendemain 00:00. */
export const formatWallDateTime = (date: string, minutes: number): string => {
    const dayOffset = Math.floor(minutes / MINUTES_PER_DAY)
    return `${addDays(date, dayOffset)}T${fromMinutes(minutes - dayOffset * MINUTES_PER_DAY)}:00`
}

/** Date et heure courantes du studio (Europe/Paris), quel que soit le fuseau du navigateur. */
export function studioNow(now: Date = new Date()): { date: string; minutes: number } {
    const parts = new Intl.DateTimeFormat("en-CA", {
        timeZone: STUDIO_TIMEZONE,
        year: "numeric",
        month: "2-digit",
        day: "2-digit",
        hour: "2-digit",
        minute: "2-digit",
        hourCycle: "h23",
    }).formatToParts(now)
    const get = (type: Intl.DateTimeFormatPartTypes) => parts.find((p) => p.type === type)?.value ?? "00"
    return { date: `${get("year")}-${get("month")}-${get("day")}`, minutes: Number(get("hour")) * 60 + Number(get("minute")) }
}

export const overlaps = (a: MinuteInterval, b: MinuteInterval): boolean => a.start < b.end && b.start < a.end

/**
 * Pourquoi la séance [start, end[ (minutes depuis minuit de `day`) n'est pas réservable, ou null si elle l'est.
 * Mêmes règles que BookableSlotPolicy côté back (qui reste la référence) : grille, même jour (fin à 24:00 seulement
 * si le studio ferme à minuit), jour ouvert, dans les horaires, aucune fermeture ; plus, côté front : pas dans le
 * passé et aucun créneau déjà réservé (`blocked`).
 */
export function slotUnavailableReason(params: {
    day: AvailabilityDay
    start: number
    end: number
    slotMinutes: number
    closures: MinuteInterval[]
    blocked: MinuteInterval[]
    now: { date: string; minutes: number }
}): string | null {
    const { day, start, end, slotMinutes, closures, blocked, now } = params
    if (start % slotMinutes !== 0 || end % slotMinutes !== 0) return `Les séances commencent et finissent par tranches de ${slotMinutes} minutes.`
    if (end <= start) return "L'heure de fin doit être après l'heure de début."
    if (!day.open) return closedDayMessage(day)
    if (start < toMinutes(day.opensAt) || end > toMinutes(day.closesAt))
        return `La séance doit se tenir entre ${day.opensAt} et ${formatTimeLabel(day.closesAt)} ce jour-là.`
    if (day.date < now.date || (day.date === now.date && start < now.minutes)) return "Ce créneau est déjà passé."
    const slot = { start, end }
    if (closures.some((c) => overlaps(slot, c))) return "Le studio est fermé sur une partie de ce créneau."
    if (blocked.some((b) => overlaps(slot, b))) return "Ce créneau chevauche une réservation existante."
    return null
}

const dayNameFormatter = new Intl.DateTimeFormat("fr-FR", { weekday: "long", timeZone: "UTC" })

export const closedDayMessage = (day: AvailabilityDay): string =>
    `Le studio est fermé le ${dayNameFormatter.format(new Date(dayNumber(day.date) * 86_400_000))}.`

/**
 * Heures de début proposées : sur la grille, dans les horaires, futures, et laissant au moins `minDuration`
 * minutes libres (durée choisie, sinon un créneau) avant la fermeture ou la prochaine indisponibilité.
 */
export function availableStartTimes(params: {
    day: AvailabilityDay
    slotMinutes: number
    minDuration: number
    closures: MinuteInterval[]
    blocked: MinuteInterval[]
    now: { date: string; minutes: number }
}): string[] {
    const { day, slotMinutes, minDuration } = params
    if (!day.open) return []
    const times: string[] = []
    for (let m = toMinutes(day.opensAt); m + minDuration <= toMinutes(day.closesAt); m += slotMinutes) {
        if (slotUnavailableReason({ ...params, start: m, end: m + minDuration }) === null) times.push(fromMinutes(m))
    }
    return times
}

/**
 * Heures de fin proposées pour un début donné : jusqu'à la fermeture ou la première indisponibilité, et au plus tôt
 * à `start + minDuration` (durée minimale du service, par défaut un créneau).
 */
export function availableEndTimes(params: {
    day: AvailabilityDay
    start: number
    slotMinutes: number
    minDuration?: number
    closures: MinuteInterval[]
    blocked: MinuteInterval[]
    now: { date: string; minutes: number }
}): string[] {
    const { day, start, slotMinutes, minDuration = slotMinutes } = params
    const times: string[] = []
    for (let end = start + slotMinutes; end <= toMinutes(day.closesAt); end += slotMinutes) {
        // Les intervalles s'allongent : au premier refus, les suivants le seront aussi
        if (slotUnavailableReason({ ...params, end }) !== null) break
        if (end - start >= minDuration) times.push(fromMinutes(end))
    }
    return times
}

const closureDateFormatter = new Intl.DateTimeFormat("fr-FR", { weekday: "short", day: "numeric", month: "short", timeZone: "UTC" })

const formatWallDate = (date: string): string => closureDateFormatter.format(new Date(dayNumber(date) * 86_400_000))

/** "du lun. 24 déc. au mar. 25 déc." / "le lun. 14 déc. de 13:00 à 18:00" ; une fermeture all-day finit le lendemain du dernier jour à 00:00. */
export function formatClosurePeriod(closure: { startAt: string; endAt: string; allDay: boolean }): string {
    const startDate = closure.startAt.slice(0, 10)
    const startTime = closure.startAt.slice(11, 16)
    if (closure.allDay) {
        const lastDay = addDays(closure.endAt.slice(0, 10), -1)
        return lastDay === startDate ? `le ${formatWallDate(startDate)}` : `du ${formatWallDate(startDate)} au ${formatWallDate(lastDay)}`
    }
    const endDate = closure.endAt.slice(0, 10)
    const endTime = closure.endAt.slice(11, 16)
    if (endDate === startDate) return `le ${formatWallDate(startDate)} de ${startTime} à ${endTime}`
    if (endDate === addDays(startDate, 1) && endTime === "00:00") return `le ${formatWallDate(startDate)} de ${startTime} à minuit`
    return `du ${formatWallDate(startDate)} ${startTime} au ${formatWallDate(endDate)} ${endTime}`
}
