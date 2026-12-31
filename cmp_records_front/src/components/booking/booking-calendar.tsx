"use client"

import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { useMemo } from "react"
import { AlertCircle, Calendar, Loader2 } from "lucide-react"
import FullCalendar from "@fullcalendar/react"
import dayGridPlugin from "@fullcalendar/daygrid"
import timeGridPlugin from "@fullcalendar/timegrid"
import interactionPlugin from "@fullcalendar/interaction"
import frLocale from "@fullcalendar/core/locales/fr"
import type { BusinessHoursInput, DateSelectArg, DayCellContentArg, EventInput, EventMountArg } from "@fullcalendar/core"
import type { CalendarEvent } from "@/lib/calendar-events"
import { safeHexColor } from "@/lib/color"
import type { BookableService } from "@/lib/services"
import { addDays, formatClosurePeriod, fromMinutes, toMinutes } from "@/lib/studio-availability"
import type { StudioAvailability } from "@/lib/studio-availability"

interface BookingCalendarProps {
  events: CalendarEvent[]
  services: BookableService[]
  availability: StudioAvailability | null
  isLoadingAvailability: boolean
  availabilityError: string
  onDateSelect: (selectInfo: DateSelectArg) => void
  isSelectionAllowed: (start: Date, end: Date) => boolean
}

// Date d'une cellule FullCalendar (fuseau "local" : heure murale conservée) -> "YYYY-MM-DD"
const cellDate = (d: Date): string =>
  `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`

// Options FullCalendar dérivées des horaires et fermetures du studio (aucune heure codée en dur)
function buildCalendarSchedule(availability: StudioAvailability) {
  const openDays = availability.openingHours.filter((d) => d.open)
  const slotMinTime = openDays.length ? fromMinutes(Math.min(...openDays.map((d) => toMinutes(d.opensAt)))) : "00:00"
  const slotMaxTime = openDays.length ? fromMinutes(Math.max(...openDays.map((d) => toMinutes(d.closesAt)))) : "24:00"

  // FullCalendar : 0 = dimanche ; le back : ISO, 7 = dimanche
  const businessHours: BusinessHoursInput = openDays.map((d) => ({
    daysOfWeek: [d.dayOfWeek % 7],
    startTime: d.opensAt,
    endTime: d.closesAt,
  }))

  // Jours fermés et fermetures exceptionnelles en événements d'arrière-plan (horodatés : pas de ligne "toute la journée")
  const backgroundEvents: EventInput[] = [
    ...availability.days
      .filter((d) => !d.open)
      .map((d) => ({
        id: `closed-${d.date}`,
        start: `${d.date}T00:00:00`,
        end: `${addDays(d.date, 1)}T00:00:00`,
        display: "background",
        title: "Fermé",
        classNames: ["studio-closed-bg"],
      })),
    ...availability.closures.map((c) => ({
      id: `closure-${c.startAt}-${c.endAt}`,
      start: c.startAt,
      end: c.endAt,
      display: "background",
      title: `Fermé : ${c.reasonLabel}`,
      classNames: ["studio-closure-bg"],
    })),
  ]

  const closedDates = new Set(availability.days.filter((d) => !d.open).map((d) => d.date))

  return {
    slotMinTime: `${slotMinTime}:00`,
    slotMaxTime: `${slotMaxTime}:00`,
    slotDuration: `${fromMinutes(availability.slotMinutes)}:00`,
    businessHours,
    backgroundEvents,
    closedDates,
    // Le calendrier ne couvre que la période renvoyée par le back (bornes incluses)
    validRange: { start: availability.period.from, end: addDays(availability.period.to, 1) },
  }
}

// Infobulle de chaque événement (créneau pris : « Réservé · <service> », fermeture : « Fermé : <motif> ») :
// le nom du service reste lisible au survol même si le titre est tronqué, sans se fier à la seule couleur
const addEventTooltip = (arg: EventMountArg) => {
  if (arg.event.title) arg.el.title = arg.event.title
}

export function BookingCalendar({
  events,
  services,
  availability,
  isLoadingAvailability,
  availabilityError,
  onDateSelect,
  isSelectionAllowed,
}: BookingCalendarProps) {
  const schedule = useMemo(() => (availability ? buildCalendarSchedule(availability) : null), [availability])
  const allEvents = useMemo<EventInput[]>(
    () => [...(schedule?.backgroundEvents ?? []), ...events],
    [schedule, events],
  )

  return (
    <div className="space-y-6">
      <Card className="bg-gray-900/50 border-gray-700">
        <CardHeader>
          <CardTitle className="text-white flex items-center">
            <Calendar className="mr-2 h-5 w-5" />
            Planning du studio
          </CardTitle>
          <CardDescription className="text-gray-400">
            Sélectionnez une date disponible pour votre session
          </CardDescription>
        </CardHeader>
        <CardContent>
          {isLoadingAvailability && (
            <div role="status" className="flex items-center justify-center p-8 text-gray-400">
              <Loader2 className="mr-2 h-5 w-5 animate-spin text-yellow-400" aria-hidden="true" />
              Chargement des horaires du studio...
            </div>
          )}
          {!isLoadingAvailability && availabilityError && (
            <p role="alert" className="flex items-center rounded-md border border-red-700 bg-red-900/50 p-4 text-sm text-red-200">
              <AlertCircle className="mr-2 h-4 w-4 shrink-0" aria-hidden="true" />
              {availabilityError}
            </p>
          )}
          {schedule && (
          <div className="fullcalendar-container">
            <FullCalendar
              plugins={[dayGridPlugin, timeGridPlugin, interactionPlugin]}
              initialView="timeGridWeek"
              locale={frLocale}
              headerToolbar={{
                left: "prev,next today",
                center: "title",
                right: "timeGridWeek",
              }}
              events={allEvents}
              selectable={true}
              selectMirror={true}
              select={onDateSelect}
              selectAllow={(span) => isSelectionAllowed(span.start, span.end)}
              height="auto"
              allDaySlot={false}
              slotMinTime={schedule.slotMinTime}
              slotMaxTime={schedule.slotMaxTime}
              slotDuration={schedule.slotDuration}
              businessHours={schedule.businessHours}
              validRange={schedule.validRange}
              dayCellClassNames={(arg: DayCellContentArg) =>
                schedule.closedDates.has(cellDate(arg.date)) ? ["studio-day-closed"] : []
              }
              dayHeaderClassNames={(arg) => (schedule.closedDates.has(cellDate(arg.date)) ? ["studio-day-closed"] : [])}
              eventDisplay="block"
              eventDidMount={addEventTooltip}
              dayMaxEvents={3}
              moreLinkClick="popover"
            />
          </div>
          )}
          {availability && availability.closures.length > 0 && (
            <div className="mt-6">
              <h3 className="text-sm font-semibold text-gray-300">Fermetures exceptionnelles</h3>
              <ul className="mt-2 space-y-1 text-sm text-gray-400">
                {availability.closures.map((c) => (
                  <li key={`${c.startAt}-${c.endAt}`}>
                    <span className="font-medium text-gray-200">{c.reasonLabel}</span> : {formatClosurePeriod(c)}
                  </li>
                ))}
              </ul>
            </div>
          )}
        </CardContent>
      </Card>

      {/* Légende : couleur de chaque service proposé, fermetures, réservations du visiteur */}
      <Card className="bg-gray-900/50 border-gray-700">
        <CardContent className="p-4">
          <h3 id="booking-calendar-legend" className="mb-3 text-sm font-semibold text-gray-300">
            Légende
          </h3>
          <ul aria-labelledby="booking-calendar-legend" className="flex flex-wrap gap-x-6 gap-y-2 text-sm">
            {services.map((service) => {
              const color = safeHexColor(service.color)
              return (
                <li key={service.slug} className="flex items-center gap-2">
                  <span
                    aria-hidden="true"
                    className="h-4 w-4 shrink-0 rounded"
                    style={{ backgroundColor: color }}
                  />
                  <span className="text-gray-300">{service.name}</span>
                </li>
              )
            })}
            <li className="flex items-center gap-2">
              <span aria-hidden="true" className="studio-legend-closed h-4 w-4 shrink-0 rounded" />
              <span className="text-gray-300">Fermé</span>
            </li>
            <li className="flex items-center gap-2">
              <span aria-hidden="true" className="studio-legend-mine h-4 w-4 shrink-0 rounded" />
              <span className="text-gray-300">Votre réservation (bordure pointillée)</span>
            </li>
          </ul>
        </CardContent>
      </Card>

      {/* Styles pour FullCalendar */}
      <style jsx global>{`
        .fullcalendar-container .fc {
          background: transparent;
          color: white;
        }
        .fullcalendar-container .fc-theme-standard .fc-scrollgrid {
          border-color: #374151;
        }
        .fullcalendar-container .fc-theme-standard td,
        .fullcalendar-container .fc-theme-standard th {
          border-color: #374151;
        }
        .fullcalendar-container .fc-col-header-cell {
          background: #1f2937;
          color: #d1d5db;
        }
        .fullcalendar-container .fc-daygrid-day {
          background: #111827;
        }
        .fullcalendar-container .fc-daygrid-day:hover {
          background: #1f2937;
        }
        .fullcalendar-container .fc-day-today {
          background: #1f2937 !important;
        }
        .fullcalendar-container .fc-button {
          background: #374151;
          border-color: #4b5563;
          color: #d1d5db;
        }
        .fullcalendar-container .fc-button:hover {
          background: #4b5563;
          border-color: #6b7280;
        }
        .fullcalendar-container .fc-button-primary:not(:disabled).fc-button-active {
          background: #facc15;
          border-color: #eab308;
          color: #000;
        }
        .fullcalendar-container .fc-timegrid-slot {
          border-color: #374151;
        }
        .fullcalendar-container .fc-timegrid-axis {
          color: #9ca3af;
        }
        .fullcalendar-container .fc-event {
          border-radius: 4px;
          font-size: 12px;
          font-weight: 500;
        }
        .fullcalendar-container .fc-more-link {
          color: #facc15;
        }
        .fullcalendar-container .fc-popover {
          background: #1f2937;
          border-color: #374151;
          color: white;
        }
        .fullcalendar-container .fc-popover-header {
          background: #374151;
        }
        .fullcalendar-container .fc .fc-non-business {
          background: rgba(55, 65, 81, 0.45);
        }
        .fullcalendar-container .fc .fc-bg-event.studio-closed-bg,
        .fullcalendar-container .fc .fc-bg-event.studio-closure-bg {
          background: #4b5563;
          opacity: 0.7;
          cursor: not-allowed;
        }
        /* Légende « Fermé » : même rendu que les fermetures du calendrier */
        .studio-legend-closed {
          background: #4b5563;
          opacity: 0.7;
        }
        /* Réservation du visiteur : bordure pointillée à la couleur du texte (contrastée avec le fond du service)
           et contour jaune détaché, visibles quel que soit le fond de la page (classe MINE_EVENT_CLASS) */
        .fullcalendar-container .fc .fc-event.studio-event-mine {
          border-width: 2px;
          border-style: dashed;
          outline: 2px solid #facc15;
          outline-offset: 1px;
          font-weight: 700;
        }
        .studio-legend-mine {
          background: #e5e7eb;
          border: 2px dashed #000;
          outline: 2px solid #facc15;
          outline-offset: 1px;
        }
        .fullcalendar-container .fc .fc-bg-event .fc-event-title {
          color: #f3f4f6;
          font-style: normal;
          font-weight: 500;
        }
        .fullcalendar-container .studio-day-closed.fc-col-header-cell {
          color: #6b7280;
          text-decoration: line-through;
        }
      `}</style>
    </div>
  )
}
