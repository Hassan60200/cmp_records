"use client"

import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { UserInfo } from "./user-info"
import { ServiceSelection } from "./service-selection"
import { DateTimeSelection } from "./date-time-selection"
import { MessageInput } from "./message-input"
import { SubmitButton } from "./submit-button"
import type { User } from "@/hooks/useAuth"
import type { useBooking } from "@/hooks/useBooking"

interface BookingFormProps {
  isAuthenticated: boolean
  user: User | null
  booking: ReturnType<typeof useBooking>
}

export function BookingForm({ isAuthenticated, user, booking }: BookingFormProps) {
  if (!isAuthenticated || !user) {
    return (
      <div className="space-y-6">
        <Card className="bg-gray-900/50 border-gray-700">
          <CardHeader>
            <CardTitle className="text-white">Veuillez vous connecter</CardTitle>
            <CardDescription className="text-gray-400">
              Pour réserver une session, veuillez vous connecter à votre compte.
            </CardDescription>
          </CardHeader>
        </Card>
      </div>
    )
  }
  return (
    <div className="space-y-6">
      <Card className="bg-gray-900/50 border-gray-700">
        <CardHeader>
          <CardTitle className="text-white">Détails de la réservation</CardTitle>
          <CardDescription className="text-gray-400">
            Choisissez votre service et remplissez les informations
          </CardDescription>
        </CardHeader>
        <CardContent>
          <form onSubmit={booking.createBooking} className="space-y-6">
            <UserInfo user={user} />


            <ServiceSelection
              services={booking.services}
              selectedServiceId={booking.selectedServiceId}
              selectedService={booking.selectedService}
              selectedDuration={booking.selectedDuration}
              isLoadingServices={booking.isLoadingServices}
              onServiceChange={booking.handleServiceChange}
              onDurationChange={booking.handleDurationChange}
              calculatePrice={booking.calculatePrice}
            />

            <DateTimeSelection
                selectedDate={booking.selectedDate}
                selectedStartTime={booking.selectedStartTime}
                selectedEndTime={booking.selectedEndTime}
                selectedDuration={booking.selectedDuration}
                timeSlots={booking.timeSlots}
                onDateChange={booking.handleDateChange}
                onTimeChange={() => {}} // fallback non utilisé ici
                onStartTimeChange={booking.handleStartTimeChange}
                onEndTimeChange={booking.handleEndTimeChange}
                calculateEndTime={booking.calculateEndTime}
                requireEndAfterStart
                minGapMinutes={0}
                disablePastTimes={(dateISO, time) =>
                    dateISO === booking.selectedDate ? booking.isPastForSelectedDate(time) : false
                }
            />

            <SubmitButton isLoading={booking.isLoading} isFormValid={booking.isFormValid()} />
          </form>
        </CardContent>
      </Card>
    </div>
  )
}
