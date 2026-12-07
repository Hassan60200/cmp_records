import type { Metadata } from "next"
import { AccountBookings } from "@/components/account/account-bookings"

export const metadata: Metadata = {
    title: "Mes réservations",
    description: "Vos séances à venir et passées au studio CMP Records : statut, annulation et ajout à votre agenda.",
}

export default function AccountBookingsPage() {
    return <AccountBookings />
}
