import type { Metadata } from "next"
import { RequireAuth } from "@/components/auth/require-auth"
import { BookingPaymentSuccess } from "@/components/booking/booking-payment-success"
import { parseBookingIdParam } from "@/lib/bookings"

export const metadata: Metadata = {
    title: "Confirmation de la réservation",
    robots: { index: false, follow: false },
}

// Retour de Stripe Checkout après paiement de l'acompte : /booking/success?booking={numéro}
export default async function BookingSuccessPage({ searchParams }: { searchParams: Promise<Record<string, string | string[] | undefined>> }) {
    const { booking } = await searchParams
    return (
        <RequireAuth>
            <BookingPaymentSuccess bookingId={parseBookingIdParam(booking)} />
        </RequireAuth>
    )
}
