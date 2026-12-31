"use client"

import { useCallback, useEffect, useMemo, useRef } from "react"
import FullCalendar from "@fullcalendar/react"
import dayGridPlugin from "@fullcalendar/daygrid"
import timeGridPlugin from "@fullcalendar/timegrid"
import listPlugin from "@fullcalendar/list"
import interactionPlugin from "@fullcalendar/interaction"
import frLocale from "@fullcalendar/core/locales/fr"
import type {
    BusinessHoursInput,
    DateSelectArg,
    DatesSetArg,
    EventClickArg,
    EventContentArg,
    EventInput,
    EventMountArg,
} from "@fullcalendar/core"
import type { AdminClosure } from "@/hooks/useStudioSchedule"
import { readableTextColor, safeHexColor } from "@/lib/color"
import {
    PLANNING_STATUS_LABELS,
    calendarDate,
    calendarMinutes,
    customerName,
    formatTimeRange,
    planningRangeOfView,
    wallDate,
} from "@/lib/planning"
import type { PlanningBooking, PlanningRange } from "@/lib/planning"
import type { BookingStatus } from "@/lib/bookings"
import { MINUTES_PER_DAY, addDays, fromMinutes, minutesFromDayStart, toMinutes } from "@/lib/studio-availability"
import type { OpeningDay } from "@/lib/studio-availability"

export const DESKTOP_DEFAULT_VIEW = "timeGridWeek"
export const MOBILE_VIEW = "listDay"
/** Vues « jour » : le récapitulatif affiche alors le jour, sinon la période. */
export const DAY_VIEWS: readonly string[] = ["timeGridDay", MOBILE_VIEW]

/** Plage sélectionnée dans le calendrier, en heure murale de Paris. */
export interface PlanningSelection {
    date: string // premier jour "YYYY-MM-DD"
    lastDate: string // dernier jour inclus (journées entières, vue mois)
    startMinutes: number // depuis minuit de `date`
    endMinutes: number // depuis minuit de `date`, 1440 = minuit
    allDay: boolean
}

export interface PlanningViewState {
    range: PlanningRange
    viewType: string
    /** Jour courant du calendrier (jour affiché en vue jour), "YYYY-MM-DD" */
    currentDate: string
}

interface PlanningCalendarProps {
    bookings: PlanningBooking[]
    closures: AdminClosure[]
    openingDays: OpeningDay[]
    slotMinutes: number
    isMobile: boolean
    onViewChange: (view: PlanningViewState) => void
    onBookingClick: (id: number) => void
    onSelect: (selection: PlanningSelection) => void
}

// Options constantes hors du rendu : un objet recréé à chaque rendu ferait recalculer la vue à FullCalendar
const PLUGINS = [dayGridPlugin, timeGridPlugin, listPlugin, interactionPlugin]
const VIEWS = { listDay: { buttonText: "Liste" } }
const MOBILE_TOOLBAR = { left: "prev,next", center: "title", right: "today" }
const DESKTOP_TOOLBAR = { left: "prev,next today", center: "title", right: "timeGridDay,timeGridWeek,dayGridMonth" }

type EventProps =
    | { kind: "booking"; bookingId: number; status: BookingStatus; label: string; textColor: string }
    | { kind: "closure"; label: string }

// Hachures de la couleur du texte (lisible sur le fond du service) pour les séances en attente d'acompte
const pendingStripes = (textColor: string): string => {
    const stripe = textColor === "#FFFFFF" ? "rgba(255,255,255,0.22)" : "rgba(0,0,0,0.18)"
    return `repeating-linear-gradient(135deg, ${stripe} 0 6px, transparent 6px 12px)`
}

/** Heures affichées : de la plus tôt ouverture à la plus tard fermeture de la semaine type, élargies aux séances chargées. */
function visibleHours(openingDays: OpeningDay[], bookings: PlanningBooking[]): { min: number; max: number } {
    const open = openingDays.filter((d) => d.open)
    let min = open.length ? Math.min(...open.map((d) => toMinutes(d.opensAt))) : 0
    let max = open.length ? Math.max(...open.map((d) => toMinutes(d.closesAt))) : MINUTES_PER_DAY
    // Saisie « hors horaires » : la séance reste visible
    for (const b of bookings) {
        const day = wallDate(b.startAt)
        min = Math.min(min, minutesFromDayStart(b.startAt, day))
        max = Math.max(max, Math.min(MINUTES_PER_DAY, minutesFromDayStart(b.endAt, day)))
    }
    // Grille de 30 min : bornes arrondies à l'heure pour un axe lisible
    return { min: Math.floor(min / 60) * 60, max: Math.min(MINUTES_PER_DAY, Math.ceil(max / 60) * 60) }
}

const toDuration = (minutes: number): string => `${fromMinutes(minutes)}:00`

function bookingEvent(booking: PlanningBooking): EventInput {
    const background = safeHexColor(booking.service.color)
    const textColor = readableTextColor(background)
    const statusLabel = PLANNING_STATUS_LABELS[booking.status]
    const title = `${customerName(booking.customer)} · ${booking.service.name}`
    const props: EventProps = {
        kind: "booking",
        bookingId: booking.id,
        status: booking.status,
        textColor,
        label: `${formatTimeRange(booking.startAt, booking.endAt)}, ${title}, ${statusLabel}`,
    }
    return {
        id: `booking-${booking.id}`,
        start: booking.startAt,
        end: booking.endAt,
        title,
        backgroundColor: background,
        // En attente : bordure pointillée de la couleur du texte (voir styles)
        borderColor: booking.status === "pending" ? textColor : background,
        textColor,
        classNames: ["planning-event", `planning-event-${booking.status}`],
        extendedProps: props,
    }
}

function closureEvent(closure: AdminClosure, asListItem: boolean): EventInput {
    const label = `Fermé : ${closure.reasonLabel}${closure.comment ? ` (${closure.comment})` : ""}`
    const props: EventProps = { kind: "closure", label }
    return {
        id: `closure-${closure.id}`,
        start: closure.startAt,
        end: closure.endAt,
        title: label,
        // Vue liste (mobile) : pas d'événements d'arrière-plan, la fermeture devient une ligne grise non cliquable
        display: asListItem ? "auto" : "background",
        interactive: false,
        backgroundColor: "#4B5563",
        borderColor: "#4B5563",
        textColor: "#F3F4F6",
        classNames: ["planning-closure"],
        extendedProps: props,
    }
}

function renderEventContent(arg: EventContentArg) {
    const props = arg.event.extendedProps as EventProps
    if (props.kind === "closure") return <span className="planning-closure-title">{arg.event.title}</span>

    const statusLabel = PLANNING_STATUS_LABELS[props.status]
    if (arg.view.type.startsWith("list")) {
        return (
            <span className="planning-event-title">
                {arg.event.title} <span className="planning-event-status-text">— {statusLabel}</span>
            </span>
        )
    }
    return (
        <div
            className="planning-event-body"
            style={props.status === "pending" ? { backgroundImage: pendingStripes(props.textColor) } : undefined}
        >
            {arg.timeText && <div className="planning-event-time">{arg.timeText}</div>}
            <div className="planning-event-title">{arg.event.title}</div>
            {/* Statut lisible sans la couleur ; « Confirmée » est le cas courant, non répété */}
            {props.status !== "confirmed" && <div className="planning-event-status">{statusLabel}</div>}
        </div>
    )
}

// Infobulle et nom accessible : heures, client, service et statut (jamais la couleur seule)
const describeEvent = (arg: EventMountArg) => {
    const props = arg.event.extendedProps as EventProps
    arg.el.title = props.label
    if (props.kind === "booking") arg.el.setAttribute("aria-label", props.label)
}

/** Calendrier du planning admin (FullCalendar) : vues jour / semaine / mois, liste du jour sur mobile. */
export function PlanningCalendar({
    bookings,
    closures,
    openingDays,
    slotMinutes,
    isMobile,
    onViewChange,
    onBookingClick,
    onSelect,
}: PlanningCalendarProps) {
    const calendarRef = useRef<FullCalendar>(null)

    // Mobile (< md) : liste du jour ; desktop : semaine
    useEffect(() => {
        const api = calendarRef.current?.getApi()
        if (!api) return
        const target = isMobile ? MOBILE_VIEW : DESKTOP_DEFAULT_VIEW
        if (isMobile !== api.view.type.startsWith("list")) api.changeView(target)
    }, [isMobile])

    const hours = useMemo(() => visibleHours(openingDays, bookings), [openingDays, bookings])

    // FullCalendar : 0 = dimanche ; le back : ISO, 7 = dimanche
    const businessHours = useMemo<BusinessHoursInput>(
        () =>
            openingDays
                .filter((d) => d.open)
                .map((d) => ({ daysOfWeek: [d.dayOfWeek % 7], startTime: d.opensAt, endTime: d.closesAt })),
        [openingDays],
    )

    const events = useMemo<EventInput[]>(
        () => [...closures.map((c) => closureEvent(c, isMobile)), ...bookings.map(bookingEvent)],
        [bookings, closures, isMobile],
    )

    const handleDatesSet = useCallback(
        (arg: DatesSetArg) => {
            onViewChange({
                range: planningRangeOfView(arg.start, arg.end),
                viewType: arg.view.type,
                currentDate: calendarDate(arg.view.calendar.getDate()),
            })
        },
        [onViewChange],
    )

    const handleEventClick = useCallback(
        (arg: EventClickArg) => {
            const props = arg.event.extendedProps as EventProps
            if (props.kind !== "booking") return
            arg.jsEvent.preventDefault()
            onBookingClick(props.bookingId)
        },
        [onBookingClick],
    )

    const handleSelect = useCallback(
        (arg: DateSelectArg) => {
            const date = calendarDate(arg.start)
            const endDate = calendarDate(arg.end)
            if (arg.allDay) {
                // Vue mois : journées entières, fin exclue
                onSelect({ date, lastDate: addDays(endDate, -1), startMinutes: 0, endMinutes: MINUTES_PER_DAY, allDay: true })
            } else {
                const startMinutes = calendarMinutes(arg.start)
                const end = `${endDate}T${fromMinutes(calendarMinutes(arg.end))}`
                const endMinutes = Math.min(MINUTES_PER_DAY, minutesFromDayStart(end, date))
                onSelect({ date, lastDate: date, startMinutes, endMinutes, allDay: false })
            }
            arg.view.calendar.unselect()
        },
        [onSelect],
    )

    return (
        <div className="planning-calendar">
            <FullCalendar
                ref={calendarRef}
                plugins={PLUGINS}
                initialView={isMobile ? MOBILE_VIEW : DESKTOP_DEFAULT_VIEW}
                locale={frLocale}
                headerToolbar={isMobile ? MOBILE_TOOLBAR : DESKTOP_TOOLBAR}
                views={VIEWS}
                events={events}
                datesSet={handleDatesSet}
                eventClick={handleEventClick}
                eventContent={renderEventContent}
                eventDidMount={describeEvent}
                selectable={!isMobile}
                selectMirror
                select={handleSelect}
                navLinks
                nowIndicator
                height="auto"
                allDaySlot={false}
                slotMinTime={toDuration(hours.min)}
                slotMaxTime={toDuration(hours.max)}
                slotDuration={toDuration(slotMinutes)}
                snapDuration={toDuration(slotMinutes)}
                businessHours={businessHours}
                eventDisplay="block"
                displayEventEnd
                dayMaxEvents
                moreLinkClick="popover"
                noEventsContent="Aucune séance ce jour-là"
            />

            {/* Thème sombre du back-office, statuts et focus visibles */}
            <style jsx global>{`
                .planning-calendar .fc {
                    background: transparent;
                    color: #f3f4f6;
                }
                .planning-calendar .fc-theme-standard .fc-scrollgrid,
                .planning-calendar .fc-theme-standard td,
                .planning-calendar .fc-theme-standard th,
                .planning-calendar .fc-theme-standard .fc-list {
                    border-color: #374151;
                }
                .planning-calendar .fc .fc-toolbar-title {
                    font-size: 1.125rem;
                    text-transform: capitalize;
                }
                .planning-calendar .fc-col-header-cell {
                    background: #1f2937;
                    color: #d1d5db;
                }
                .planning-calendar .fc-daygrid-day,
                .planning-calendar .fc-timegrid-col {
                    background: #111827;
                }
                .planning-calendar .fc .fc-day-today {
                    background: #1f2937 !important;
                }
                .planning-calendar .fc .fc-non-business {
                    background: rgba(55, 65, 81, 0.45);
                }
                .planning-calendar .fc .fc-button {
                    background: #374151;
                    border-color: #4b5563;
                    color: #e5e7eb;
                }
                .planning-calendar .fc .fc-button:hover {
                    background: #4b5563;
                }
                .planning-calendar .fc .fc-button-primary:not(:disabled).fc-button-active,
                .planning-calendar .fc .fc-button-primary:not(:disabled):active {
                    background: #facc15;
                    border-color: #eab308;
                    color: #000;
                }
                .planning-calendar .fc .fc-button:focus-visible,
                .planning-calendar .fc a:focus-visible,
                .planning-calendar .fc .fc-event:focus-visible,
                .planning-calendar .fc .fc-list-event:focus-visible {
                    outline: 3px solid #facc15;
                    outline-offset: 2px;
                    box-shadow: none;
                }
                .planning-calendar .fc .fc-button:focus {
                    box-shadow: none;
                }
                .planning-calendar .fc-timegrid-axis,
                .planning-calendar .fc-timegrid-slot-label {
                    color: #9ca3af;
                }
                .planning-calendar .fc a.fc-col-header-cell-cushion,
                .planning-calendar .fc a.fc-daygrid-day-number {
                    color: inherit;
                }
                .planning-calendar .fc-event {
                    border-radius: 4px;
                    font-size: 12px;
                    cursor: pointer;
                }
                .planning-calendar .planning-event-body {
                    height: 100%;
                    padding: 1px 3px;
                    overflow: hidden;
                }
                .planning-calendar .planning-event-time {
                    font-size: 11px;
                }
                .planning-calendar .planning-event-title {
                    font-weight: 600;
                }
                .planning-calendar .planning-event-status {
                    font-size: 10px;
                    font-weight: 700;
                    text-transform: uppercase;
                    letter-spacing: 0.03em;
                }
                /* En attente d'acompte : bordure pointillée + hachures */
                .planning-calendar .fc .fc-event.planning-event-pending {
                    border-width: 2px;
                    border-style: dashed;
                }
                /* Annulée : estompée et barrée */
                .planning-calendar .fc .fc-event.planning-event-cancelled {
                    opacity: 0.55;
                }
                .planning-calendar .fc .planning-event-cancelled .planning-event-title {
                    text-decoration: line-through;
                }
                /* Fermetures : gris, non cliquables */
                .planning-calendar .fc .fc-bg-event.planning-closure {
                    background: #4b5563;
                    opacity: 0.7;
                }
                .planning-calendar .fc .fc-bg-event .planning-closure-title {
                    display: block;
                    padding: 2px 4px;
                    color: #f3f4f6;
                    font-size: 11px;
                    font-style: normal;
                }
                .planning-calendar .fc-list-event.planning-closure {
                    cursor: default;
                    color: #d1d5db;
                    font-style: italic;
                }
                /* Vue liste (mobile) */
                .planning-calendar .fc .fc-list-day-cushion,
                .planning-calendar .fc .fc-list-sticky .fc-list-day > * {
                    background: #1f2937;
                }
                .planning-calendar .fc .fc-list-event:hover td {
                    background: #1f2937;
                }
                .planning-calendar .fc .fc-list-empty {
                    background: #111827;
                    color: #9ca3af;
                }
                .planning-calendar .fc .planning-event-status-text {
                    font-weight: 400;
                    color: #d1d5db;
                }
                .planning-calendar .fc-popover {
                    background: #1f2937;
                    border-color: #374151;
                }
                .planning-calendar .fc .fc-popover-header {
                    background: #374151;
                    color: #f3f4f6;
                }
                .planning-calendar .fc .fc-highlight {
                    background: rgba(250, 204, 21, 0.25);
                }
                .planning-calendar .fc .fc-more-link {
                    color: #facc15;
                }
            `}</style>
        </div>
    )
}
