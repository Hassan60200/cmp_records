// Services du studio, gérés en base par le back (agrégat Service) : aucun libellé ni prix codé en dur côté front.
// Icône d'un service : composant ServiceIcon (src/components/services/service-icon.tsx), déduite du slug.

/** Service réservable renvoyé par GET /api/booking/services (ServiceJson::public), déjà trié par displayOrder. */
export interface BookableService {
    id: string // = slug, valeur à envoyer dans le champ "service" de POST /api/bookings
    slug: string
    name: string
    icon: string // nom d'icône lucide déduit du slug par le back (non utilisé : voir ServiceIcon)
    description: string
    hourlyPriceCents: number | null // TTC ; null = tarif à définir, 0 = gratuit
    currency: "EUR"
    priced: boolean
    minDurationMinutes: number // multiple de 30
    displayOrder: number
    color: string // "#RRGGBB" en majuscules (HexColor), couleur des créneaux de ce service dans le calendrier
    depositPercent: number // pourcentage d'acompte en ligne (BOOKING_DEPOSIT_PERCENT), identique pour tous les services
    minDepositCents: number // acompte minimal (DepositPolicy::MINIMUM_CENTS) : en dessous, aucun acompte demandé
}

/** Service d'une réservation dans les listes (ServiceJson::ofBooking). `slug` et `label` peuvent manquer sur une ancienne réponse. */
export interface ApiBookingService {
    id: string // slug
    name: string // slug en majuscules ("RECORDING"), ancien contrat
    slug?: string
    label?: string // nom actuel du service
}

/** Nom affichable du service d'une réservation : `label`, sinon l'ancien `name`. */
export const getServiceLabel = (service: ApiBookingService): string => service.label || service.name

/** Slug du service d'une réservation (`slug`, sinon `id`). */
export const getServiceSlug = (service: ApiBookingService): string => service.slug || service.id

/** Services triés comme dans le catalogue : ordre d'affichage croissant, puis nom. */
export const sortServices = <T extends { displayOrder: number; name: string }>(services: T[]): T[] =>
    [...services].sort((a, b) => a.displayOrder - b.displayOrder || a.name.localeCompare(b.name, "fr"))

/** Durée en minutes, comme MinimumDuration::formatMinutes côté back : "30 min", "2 h", "1 h 30". */
export function formatMinutes(minutes: number): string {
    const hours = Math.floor(minutes / 60)
    const rest = minutes % 60
    if (hours === 0) return `${rest} min`
    return rest === 0 ? `${hours} h` : `${hours} h ${String(rest).padStart(2, "0")}`
}

/** Message du back (Service::assertBookableFor) si la séance est plus courte que la durée minimale du service. */
export function minDurationProblem(service: Pick<BookableService, "name" | "minDurationMinutes">, minutes: number): string | null {
    if (minutes >= service.minDurationMinutes) return null
    return `La durée minimale d'une séance « ${service.name} » est de ${formatMinutes(service.minDurationMinutes)} (séance demandée : ${formatMinutes(minutes)}).`
}
