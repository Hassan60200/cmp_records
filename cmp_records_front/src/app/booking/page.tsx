"use client"
import { BookingCalendar } from "@/components/booking/booking-calendar"
import { BookingForm } from "@/components/booking/booking-form"
import { BookingHeader } from "@/components/booking/booking-header"
import { BookingMessages } from "@/components/booking/booking-messages"
import { useAuth } from "@/hooks/useAuth"
import { useBooking } from "@/hooks/useBooking"

export default function BookingPage() {
    const { isAuthenticated, user } = useAuth()
    const booking = useBooking()

    return (
        <div className="min-h-screen bg-black text-white">
            <div className="container mx-auto px-4 py-8">
                <BookingHeader />
                <BookingMessages error={booking.error} success={booking.success} />

                <div className="grid lg:grid-cols-2 gap-12">
                    <BookingCalendar
                        events={booking.calendarEvents}
                        services={booking.services}
                        availability={booking.availability}
                        isLoadingAvailability={booking.isLoadingAvailability}
                        availabilityError={booking.availabilityError}
                        onDateSelect={booking.handleDateSelect}
                        isSelectionAllowed={booking.isCalendarSelectionAllowed}
                    />

                    <BookingForm isAuthenticated={isAuthenticated} user={user} booking={booking} />
                </div>
            </div>
        </div>
    )
}
