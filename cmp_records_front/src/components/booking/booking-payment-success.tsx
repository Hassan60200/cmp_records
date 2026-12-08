"use client"

import Link from "next/link"
import { AlertCircle, CheckCircle, Clock, Loader2, XCircle } from "lucide-react"
import { Button } from "@/components/ui/button"
import { PaymentReturnCard } from "@/components/booking/payment-return-card"
import { useBookingConfirmation } from "@/hooks/useBookingConfirmation"
import { formatCents } from "@/lib/money"
import { formatWallClockDateTime } from "@/lib/payments"

const primaryButton = "bg-yellow-400 text-black hover:bg-yellow-500"
const outlineButton = "border-gray-600 bg-transparent text-gray-300 hover:bg-gray-800 hover:text-yellow-400"

function MyBookingsButton({ variant = "primary" }: { variant?: "primary" | "outline" }) {
    return (
        <Button asChild variant={variant === "outline" ? "outline" : "default"} className={variant === "outline" ? outlineButton : primaryButton}>
            <Link href="/account/bookings">Voir mes réservations</Link>
        </Button>
    )
}

/**
 * Retour de Stripe Checkout après paiement : la réservation reste `pending` jusqu'au webhook reçu par le back.
 * Le statut est relu jusqu'à `confirmed` (voir useBookingConfirmation) ; l'acompte (`payment`) précise le message.
 */
export function BookingPaymentSuccess({ bookingId }: { bookingId: number | null }) {
    const { state, retry } = useBookingConfirmation(bookingId)

    if (bookingId === null) {
        return (
            <PaymentReturnCard icon={AlertCircle} iconClassName="text-red-400" title="Réservation introuvable" role="alert" actions={<MyBookingsButton />}>
                <p>Le lien ne précise pas de réservation. Retrouvez le statut de vos réservations dans votre espace client.</p>
            </PaymentReturnCard>
        )
    }

    switch (state.phase) {
        case "checking":
            return (
                <PaymentReturnCard icon={Loader2} iconClassName="animate-spin text-yellow-400" title="Confirmation en cours…">
                    <p>Merci ! Votre paiement a bien été transmis.</p>
                    <p>Nous confirmons votre réservation #{bookingId} ; cela ne prend généralement que quelques secondes.</p>
                </PaymentReturnCard>
            )
        case "confirmed":
            return (
                <PaymentReturnCard icon={CheckCircle} iconClassName="text-green-400" title="Réservation confirmée" actions={<MyBookingsButton />}>
                    <p>
                        {state.payment?.status === "paid"
                            ? `Votre acompte de ${formatCents(state.payment.amountCents)} TTC est payé${state.payment.paidAt ? ` (le ${formatWallClockDateTime(state.payment.paidAt)})` : ""} et votre réservation #${bookingId} est confirmée.`
                            : `Votre réservation #${bookingId} est confirmée.`}
                    </p>
                    <p>Un e-mail de confirmation vous a été envoyé. Le reste du prix de la séance se règle au studio.</p>
                </PaymentReturnCard>
            )
        case "cancelled":
            return (
                <PaymentReturnCard
                    icon={XCircle}
                    iconClassName="text-red-400"
                    title="Réservation annulée"
                    role="alert"
                    actions={
                        <>
                            <Button asChild className={primaryButton}>
                                <Link href="/booking">Faire une nouvelle réservation</Link>
                            </Button>
                            <MyBookingsButton variant="outline" />
                        </>
                    }
                >
                    {state.payment?.status === "refunded" ? (
                        <p>
                            La réservation #{bookingId} a été annulée et votre acompte de {formatCents(state.payment.amountCents)} TTC
                            vous est remboursé (un e-mail vous le confirme).
                        </p>
                    ) : (
                        <>
                            <p>La réservation #{bookingId} a été annulée : le délai de paiement de l&apos;acompte était dépassé.</p>
                            <p>Si un paiement a malgré tout été débité, il vous est automatiquement remboursé (un e-mail vous le confirme).</p>
                        </>
                    )}
                </PaymentReturnCard>
            )
        case "slow":
            return (
                <PaymentReturnCard
                    icon={Clock}
                    iconClassName="text-yellow-400"
                    title="Confirmation plus longue que prévu"
                    actions={
                        <>
                            <Button onClick={retry} className={primaryButton}>
                                Vérifier à nouveau
                            </Button>
                            <MyBookingsButton variant="outline" />
                        </>
                    }
                >
                    <p>La confirmation de votre réservation #{bookingId} prend plus de temps que prévu.</p>
                    <p>
                        Inutile de payer à nouveau : vous recevrez un e-mail dès qu&apos;elle sera confirmée, et son statut est
                        visible dans votre espace client.
                    </p>
                </PaymentReturnCard>
            )
        case "error":
            return (
                <PaymentReturnCard icon={AlertCircle} iconClassName="text-red-400" title="Réservation introuvable" role="alert" actions={<MyBookingsButton />}>
                    <p>{state.message}</p>
                </PaymentReturnCard>
            )
    }
}
