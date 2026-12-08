"use client"

import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { UserInfo } from "./user-info"
import { ServiceSelection } from "./service-selection"
import { DateTimeSelection } from "./date-time-selection"
import { SubmitButton } from "./submit-button"
import { BookingSummary } from "./booking-summary"
import { DepositTerms } from "./deposit-terms"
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
              isLoadingServices={booking.isLoadingServices}
              servicesError={booking.servicesError}
              onServiceChange={booking.handleServiceChange}
              onRetry={() => void booking.getServices()}
            />

            <DateTimeSelection
                selectedDate={booking.selectedDate}
                selectedStartTime={booking.selectedStartTime}
                selectedEndTime={booking.selectedEndTime}
                minDuration={booking.selectedService ? booking.minDuration : null}
                startTimeSlots={booking.startTimeSlots}
                endTimeSlots={booking.endTimeSlots}
                minDate={booking.availability?.period.from}
                maxDate={booking.availability?.period.to}
                dateUnavailableMessage={booking.dateUnavailableMessage}
                onDateChange={booking.handleDateChange}
                onTimeChange={() => {}} // fallback non utilisé ici
                onStartTimeChange={booking.handleStartTimeChange}
                onEndTimeChange={booking.handleEndTimeChange}
            />

            <BookingSummary
              service={booking.selectedService}
              durationMinutes={booking.selectedDurationMinutes}
              estimatedPriceCents={booking.estimatedPriceCents}
              depositEstimate={booking.depositEstimate}
            />

            {booking.requiresDeposit && (
              <DepositTerms
                accepted={booking.cgvAccepted}
                onAcceptedChange={booking.setCgvAccepted}
                disabled={booking.isLoading || booking.isRedirectingToPayment}
              />
            )}

            <SubmitButton
              isLoading={booking.isLoading}
              isRedirecting={booking.isRedirectingToPayment}
              isFormValid={booking.isFormValid()}
              requiresDeposit={booking.requiresDeposit}
            />
          </form>
        </CardContent>
      </Card>
    </div>
  )
}
