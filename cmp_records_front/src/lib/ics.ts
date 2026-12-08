// Génération d'un fichier iCalendar (RFC 5545) pour une réservation, 100 % côté client et sans dépendance.
//
// Choix du fuseau : le back renvoie des heures murales du studio (Europe/Paris) sans fuseau. Elles sont écrites
// telles quelles avec TZID=Europe/Paris, accompagnées du VTIMEZONE correspondant (règles CET/CEST de l'UE) :
// aucune conversion n'est faite dans le navigateur (dont le fuseau peut être quelconque), ce qui évite toute
// erreur de décalage, et l'agenda affiche la séance à la bonne heure quel que soit le fuseau de l'utilisateur.
// Seul DTSTAMP (instant de génération) est en UTC, comme l'exige la norme.

/** Domaine des UID : stable, pour qu'un second import de la même réservation mette à jour l'événement. */
export const ICS_UID_DOMAIN = "cmprecords.fr"

export const ICS_TIMEZONE = "Europe/Paris"

export interface BookingCalendarEvent {
    bookingId: number
    /** Nom réel du service (service.label de l'API), repris dans SUMMARY : « Séance <service> – CMP Records » */
    serviceLabel: string
    /** Heure murale du studio, "YYYY-MM-DD HH:mm:ss" (ou "YYYY-MM-DDTHH:mm:ss") telle que renvoyée par le back */
    start: string
    end: string
    description?: string
}

const CRLF = "\r\n"
const MAX_LINE_OCTETS = 75

// Définition de Europe/Paris (UE depuis 1996) : heure d'été du dernier dimanche de mars 02:00 au dernier
// dimanche d'octobre 03:00 (heure locale). DTSTART en 1970 = premières occurrences de ces règles.
const PARIS_VTIMEZONE = [
    "BEGIN:VTIMEZONE",
    `TZID:${ICS_TIMEZONE}`,
    "BEGIN:DAYLIGHT",
    "TZOFFSETFROM:+0100",
    "TZOFFSETTO:+0200",
    "TZNAME:CEST",
    "DTSTART:19700329T020000",
    "RRULE:FREQ=YEARLY;BYMONTH=3;BYDAY=-1SU",
    "END:DAYLIGHT",
    "BEGIN:STANDARD",
    "TZOFFSETFROM:+0200",
    "TZOFFSETTO:+0100",
    "TZNAME:CET",
    "DTSTART:19701025T030000",
    "RRULE:FREQ=YEARLY;BYMONTH=10;BYDAY=-1SU",
    "END:STANDARD",
    "END:VTIMEZONE",
]

/** Échappement d'une valeur TEXT (RFC 5545 § 3.3.11) : \ ; , et retours à la ligne. */
export function escapeIcsText(value: string): string {
    return value
        .replace(/\\/g, "\\\\")
        .replace(/;/g, "\\;")
        .replace(/,/g, "\\,")
        .replace(/\r\n|\r|\n/g, "\\n")
}

/** "2026-12-24 14:30:00" → "20261224T143000" (date-heure locale, sans conversion). */
export function toIcsLocalDateTime(wallClock: string): string {
    const match = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})(?::(\d{2}))?$/.exec(wallClock.trim())
    if (!match) throw new Error(`Date invalide pour l'agenda : "${wallClock}"`)
    const [, year, month, day, hours, minutes, seconds = "00"] = match
    return `${year}${month}${day}T${hours}${minutes}${seconds}`
}

/** Instant en UTC au format iCalendar : "20261207T101500Z". */
export function toIcsUtcDateTime(date: Date): string {
    return date.toISOString().replace(/\.\d{3}Z$/, "Z").replace(/[-:]/g, "")
}

const utf8Length = (value: string): number => new TextEncoder().encode(value).length

/**
 * Pliage des lignes à 75 octets (RFC 5545 § 3.1) : la suite repart sur une nouvelle ligne commençant par une
 * espace. Découpe par point de code pour ne jamais couper un caractère UTF-8 multi-octets.
 */
export function foldIcsLine(line: string): string {
    if (utf8Length(line) <= MAX_LINE_OCTETS) return line
    const parts: string[] = []
    let current = ""
    let currentOctets = 0
    for (const char of line) {
        const octets = utf8Length(char)
        // Les lignes de continuation commencent par une espace, qui compte dans les 75 octets
        const limit = parts.length === 0 ? MAX_LINE_OCTETS : MAX_LINE_OCTETS - 1
        if (currentOctets + octets > limit) {
            parts.push(current)
            current = ""
            currentOctets = 0
        }
        current += char
        currentOctets += octets
    }
    parts.push(current)
    return parts.join(`${CRLF} `)
}

/** Contenu du fichier .ics d'une réservation. Fonction pure : `now` sert uniquement au DTSTAMP. */
export function buildBookingIcs(event: BookingCalendarEvent, now: Date): string {
    const summary = `Séance ${event.serviceLabel} – CMP Records`
    const lines = [
        "BEGIN:VCALENDAR",
        "VERSION:2.0",
        "PRODID:-//CMP Records//Reservations//FR",
        "CALSCALE:GREGORIAN",
        "METHOD:PUBLISH",
        ...PARIS_VTIMEZONE,
        "BEGIN:VEVENT",
        `UID:booking-${event.bookingId}@${ICS_UID_DOMAIN}`,
        `DTSTAMP:${toIcsUtcDateTime(now)}`,
        `DTSTART;TZID=${ICS_TIMEZONE}:${toIcsLocalDateTime(event.start)}`,
        `DTEND;TZID=${ICS_TIMEZONE}:${toIcsLocalDateTime(event.end)}`,
        `SUMMARY:${escapeIcsText(summary)}`,
        ...(event.description ? [`DESCRIPTION:${escapeIcsText(event.description)}`] : []),
        "STATUS:CONFIRMED",
        "TRANSP:OPAQUE",
        "END:VEVENT",
        "END:VCALENDAR",
    ]
    // CRLF après chaque ligne, y compris la dernière
    return lines.map(foldIcsLine).join(CRLF) + CRLF
}

export const bookingIcsFileName = (bookingId: number): string => `cmp-records-reservation-${bookingId}.ics`
