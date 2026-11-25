"use client"

import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Calendar } from "lucide-react"
import FullCalendar from "@fullcalendar/react"
import dayGridPlugin from "@fullcalendar/daygrid"
import timeGridPlugin from "@fullcalendar/timegrid"
import interactionPlugin from "@fullcalendar/interaction"
import frLocale from "@fullcalendar/core/locales/fr"
import type { DateSelectArg } from "@fullcalendar/core"
import type { CalendarEvent } from "@/hooks/useBooking"

interface BookingCalendarProps {
  events: CalendarEvent[]
  onDateSelect: (selectInfo: DateSelectArg) => void
}

export function BookingCalendar({ events, onDateSelect }: BookingCalendarProps) {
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
              events={events}
              selectable={true}
              selectMirror={true}
              select={onDateSelect}
              height="auto"
              allDaySlot={false}
              slotMinTime="09:00:00"
              slotMaxTime="22:00:00"
              businessHours={{
                daysOfWeek: [1, 2, 3, 4, 5, 6, 0],
                startTime: "09:00",
                endTime: "22:00",
              }}
              eventDisplay="block"
              dayMaxEvents={3}
              moreLinkClick="popover"
            />
          </div>
        </CardContent>
      </Card>

      {/* Légende */}
      <Card className="bg-gray-900/50 border-gray-700">
        <CardContent className="p-4">
          <div className="flex items-center justify-between text-sm">
            <div className="flex items-center space-x-2">
              <div className="w-4 h-4 bg-red-500 rounded"></div>
              <span className="text-gray-300">Réservé</span>
            </div>
            <div className="flex items-center space-x-2">
              <div className="w-4 h-4 bg-yellow-400 rounded"></div>
              <span className="text-gray-300">Votre réservation</span>
            </div>
            <div className="flex items-center space-x-2">
              <div className="w-4 h-4 bg-green-500 rounded"></div>
              <span className="text-gray-300">Disponible</span>
            </div>
          </div>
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
      `}</style>
    </div>
  )
}
