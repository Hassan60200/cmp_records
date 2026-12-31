/**
 * Dates de séance en heure murale de Paris (celle du studio et de l'API), calculées à partir d'aujourd'hui :
 * jamais de date figée qui deviendrait passée.
 */
export function parisDate(daysFromToday: number): string {
    const today = new Intl.DateTimeFormat("en-CA", {
        timeZone: "Europe/Paris",
        year: "numeric",
        month: "2-digit",
        day: "2-digit",
    }).format(new Date())
    const [year, month, day] = today.split("-").map(Number)
    return new Date(Date.UTC(year, month - 1, day + daysFromToday)).toISOString().slice(0, 10)
}

/** Format attendu par POST /api/bookings : `YYYY-MM-DDTHH:mm:00`, sans fuseau. */
export function wallClock(date: string, time: string): string {
    return `${date}T${time}:00`
}
