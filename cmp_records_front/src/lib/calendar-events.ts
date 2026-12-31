// Créneaux pris du calendrier de réservation (GET /api/booking/slots) mis en forme pour FullCalendar.
import { readableTextColor, safeHexColor } from "@/lib/color"
import type { BookableService } from "@/lib/services"

/** Créneau pris renvoyé par GET /api/booking/slots (aucune donnée client). */
export interface BusySlot {
    startAt: string // "YYYY-MM-DDTHH:mm:ss", heure murale de Paris sans fuseau
    endAt: string
    service: string // slug du service
    color: string // "#RRGGBB" du service
    mine: boolean // réservation du visiteur connecté (cookie JWT)
}

/** Événement FullCalendar d'un créneau pris. */
export interface CalendarEvent {
    id: string
    title: string // aussi repris en infobulle (attribut title, voir eventDidMount)
    start: string
    end: string
    backgroundColor: string
    borderColor: string
    textColor: string
    classNames: string[]
    extendedProps: { mine: boolean; serviceName: string | null }
}

/** Classe CSS des créneaux du visiteur (bordure pointillée + contour, voir booking-calendar.tsx). */
export const MINE_EVENT_CLASS = "studio-event-mine"

/** Titre d'un créneau : nom du service s'il est encore proposé (sinon inconnu du catalogue public : titre seul). */
export function busySlotTitle(mine: boolean, serviceName: string | null): string {
    const base = mine ? "Votre réservation" : "Réservé"
    return serviceName ? `${base} · ${serviceName}` : base
}

/**
 * Créneaux pris → événements : fond et bordure à la couleur du service, texte noir ou blanc selon le meilleur
 * contraste WCAG. Créneau du visiteur : bordure à la couleur du texte (contrastée avec le fond) et classe dédiée.
 * Nom du service retrouvé par le slug dans GET /api/booking/services (services actifs seulement).
 */
export function busySlotsToEvents(slots: BusySlot[], services: BookableService[]): CalendarEvent[] {
    const names = new Map(services.map((s) => [s.slug, s.name]))
    return slots.map((slot, index) => {
        const background = safeHexColor(slot.color)
        const text = readableTextColor(background)
        const serviceName = names.get(slot.service) ?? null
        return {
            id: `slot-${index}-${slot.startAt}-${slot.endAt}`,
            title: busySlotTitle(slot.mine, serviceName),
            start: slot.startAt,
            end: slot.endAt,
            backgroundColor: background,
            borderColor: slot.mine ? text : background,
            textColor: text,
            classNames: slot.mine ? [MINE_EVENT_CLASS] : [],
            extendedProps: { mine: slot.mine, serviceName },
        }
    })
}
