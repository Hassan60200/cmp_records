import type { Metadata } from "next"
import { BookingPaymentCancelled } from "@/components/booking/booking-payment-cancelled"
import { parseBookingIdParam } from "@/lib/bookings"

export const metadata: Metadata = {
    title: "Paiement abandonné",
    robots: { index: false, follow: false },
}

// Retour de Stripe Checkout sans paiement : /booking/cancel?booking={numéro}. Pas de garde : un visiteur non connecté
// (session expirée pendant le paiement) voit un message général et un lien de connexion ; connecté, la réservation
// est lue par GET /api/bookings/{id} et « Reprendre le paiement » utilise payment.paymentUrl.
export default async function BookingCancelPage({ searchParams }: { searchParams: Promise<Record<string, string | string[] | undefined>> }) {
    const { booking } = await searchParams
    return <BookingPaymentCancelled bookingId={parseBookingIdParam(booking)} />
}
