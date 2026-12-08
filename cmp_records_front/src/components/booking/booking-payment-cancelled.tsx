"use client"

import { useState } from "react"
import Link from "next/link"
import { CheckCircle, CreditCard, Loader2, XCircle } from "lucide-react"
import { Button } from "@/components/ui/button"
import { PaymentReturnCard } from "@/components/booking/payment-return-card"
import { useAuth } from "@/hooks/useAuth"
import { useBookingPayment } from "@/hooks/useBookingPayment"
import { formatCents } from "@/lib/money"
import { formatWallClockDateTime } from "@/lib/payments"

const primaryButton = "bg-yellow-400 text-black hover:bg-yellow-500"
const outlineButton = "border-gray-600 bg-transparent text-gray-300 hover:bg-gray-800 hover:text-yellow-400"

const bookingLabel = (bookingId: number | null) => (bookingId !== null ? `Votre réservation #${bookingId}` : "Votre réservation")

/**
 * Retour de Stripe Checkout sans paiement (« Retour » sur la page Stripe) : /booking/cancel?booking={n°}.
 * La réservation reste en attente jusqu'à l'échéance du paiement, puis le back l'annule et libère le créneau.
 *
 * Pas de garde d'accès : la page s'affiche aussi pour un visiteur dont la session a expiré pendant le paiement
 * (message général et lien de connexion, aucun appel). Connecté : la réservation est lue par GET /api/bookings/{id}
 * (propriétaire seulement) et « Reprendre le paiement » utilise `payment.paymentUrl`, tant que le back la renvoie.
 */
export function BookingPaymentCancelled({ bookingId }: { bookingId: number | null }) {
    const { user, isLoading: isAuthLoading } = useAuth()
    const { state, resume } = useBookingPayment(bookingId, user !== null)
    const [resumeError, setResumeError] = useState<string | null>(null)

    const myBookingsButton = user && (
        <Button asChild variant="outline" className={outlineButton}>
            <Link href="/account/bookings">Voir mes réservations</Link>
        </Button>
    )
    const newBookingButton = (
        <Button asChild variant="outline" className={outlineButton}>
            <Link href="/booking">Choisir un autre créneau</Link>
        </Button>
    )

    if (isAuthLoading || state.phase === "loading") {
        return (
            <PaymentReturnCard icon={Loader2} iconClassName="animate-spin text-yellow-400" title="Paiement abandonné">
                <p>Aucun acompte n&apos;a été débité.</p>
                <p>Vérification de votre réservation…</p>
            </PaymentReturnCard>
        )
    }

    if (state.phase === "ready" && state.status === "confirmed") {
        return (
            <PaymentReturnCard
                icon={CheckCircle}
                iconClassName="text-green-400"
                title="Réservation déjà confirmée"
                actions={myBookingsButton}
            >
                <p>
                    {bookingLabel(bookingId)} est confirmée
                    {state.payment?.status === "paid" ? ` : l'acompte de ${formatCents(state.payment.amountCents)} TTC a bien été payé` : ""}.
                </p>
            </PaymentReturnCard>
        )
    }

    if (state.phase === "ready" && state.status === "cancelled") {
        return (
            <PaymentReturnCard
                icon={XCircle}
                iconClassName="text-red-400"
                title="Réservation annulée"
                actions={
                    <>
                        <Button asChild className={primaryButton}>
                            <Link href="/booking">Faire une nouvelle réservation</Link>
                        </Button>
                        {myBookingsButton}
                    </>
                }
            >
                <p>
                    {bookingLabel(bookingId)} a été annulée
                    {state.payment?.status === "expired" ? " : l'acompte n'a pas été payé dans le délai" : ""}. Le créneau
                    a été libéré.
                </p>
            </PaymentReturnCard>
        )
    }

    // En attente : paiement encore possible (URL renvoyée par le back) ou échéance atteinte
    const payment = state.phase === "ready" ? state.payment : null
    const canResume = payment?.status === "pending" && payment.paymentUrl !== null

    const onResume = () => {
        setResumeError(null)
        if (!resume()) {
            setResumeError("Le délai de paiement est dépassé : la réservation va être annulée et le créneau libéré.")
        }
    }

    let details: string
    if (canResume && payment) {
        details = ` : vous pouvez encore payer l'acompte de ${formatCents(payment.amountCents)} TTC jusqu'au ${formatWallClockDateTime(payment.expiresAt)} (heure de Paris). Passé ce délai, elle sera annulée et le créneau libéré.`
    } else if (payment?.status === "pending") {
        details = ` et le délai de paiement (${formatWallClockDateTime(payment.expiresAt)}, heure de Paris) est dépassé : elle va être annulée et le créneau libéré.`
    } else {
        details =
            " : sans paiement de l'acompte, elle sera annulée automatiquement à l'expiration du délai de paiement et le créneau sera libéré."
    }

    return (
        <PaymentReturnCard
            icon={XCircle}
            iconClassName="text-yellow-400"
            title="Paiement abandonné"
            actions={
                <>
                    {canResume && (
                        <Button onClick={onResume} className={primaryButton}>
                            <CreditCard className="h-4 w-4" aria-hidden="true" />
                            Reprendre le paiement
                        </Button>
                    )}
                    {!user && bookingId !== null && (
                        <Button asChild className={primaryButton}>
                            <Link href="/login">Se connecter pour reprendre le paiement</Link>
                        </Button>
                    )}
                    {newBookingButton}
                    {myBookingsButton}
                </>
            }
        >
            <p>Aucun acompte n&apos;a été débité.</p>
            <p>
                {bookingLabel(bookingId)} n&apos;est pas confirmée{details}
            </p>
            {!user && bookingId !== null && (
                <p>Connectez-vous pour retrouver cette réservation et reprendre le paiement depuis « Mes réservations ».</p>
            )}
            {state.phase === "error" && <p role="alert">{state.message}</p>}
            {resumeError && <p role="alert">{resumeError}</p>}
        </PaymentReturnCard>
    )
}
