"use client"

import { AlertCircle, Loader2 } from "lucide-react"
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from "@/components/ui/alert-dialog"
import type { UserBooking } from "@/hooks/useUserBookings"
import { dateFormatter, timeFormatter } from "@/lib/bookings"

interface CancelBookingDialogProps {
    booking: UserBooking | null
    isCancelling: boolean
    error: string | null
    onClose: () => void
    onConfirm: () => void
}

/** Confirmation d'annulation par le client ; en cas de refus (ex. 409), le message du back reste affiché. */
export function CancelBookingDialog({ booking, isCancelling, error, onClose, onConfirm }: CancelBookingDialogProps) {
    return (
        <AlertDialog open={booking !== null} onOpenChange={(open) => !open && onClose()}>
            <AlertDialogContent className="border-gray-700 bg-gray-900 text-white">
                <AlertDialogHeader>
                    <AlertDialogTitle>Annuler la réservation #{booking?.id} ?</AlertDialogTitle>
                    <AlertDialogDescription className="text-gray-400">
                        {booking && (
                            <>
                                {booking.serviceLabel}, le {dateFormatter.format(booking.startAt)} de{" "}
                                {timeFormatter.format(booking.startAt)} à {timeFormatter.format(booking.endAt)}.
                                <br />
                                Le créneau sera libéré. Si vous avez payé un acompte, il vous sera intégralement remboursé ;
                                un paiement en attente sera abandonné. Cette action est irréversible.
                            </>
                        )}
                    </AlertDialogDescription>
                </AlertDialogHeader>
                {error && (
                    <div
                        role="alert"
                        className="flex items-start rounded-lg border border-red-700 bg-red-900/50 p-3 text-sm text-red-200"
                    >
                        <AlertCircle className="mt-0.5 mr-2 h-4 w-4 shrink-0" aria-hidden="true" />
                        {error}
                    </div>
                )}
                <AlertDialogFooter>
                    <AlertDialogCancel
                        disabled={isCancelling}
                        className="border-gray-600 bg-transparent text-gray-300 hover:bg-gray-800"
                    >
                        {error ? "Fermer" : "Retour"}
                    </AlertDialogCancel>
                    {!error && (
                        <AlertDialogAction
                            disabled={isCancelling}
                            onClick={(e) => {
                                e.preventDefault() // garder la fenêtre ouverte pendant l'appel
                                onConfirm()
                            }}
                            className="bg-red-600 text-white hover:bg-red-700"
                        >
                            {isCancelling && <Loader2 className="mr-2 h-4 w-4 animate-spin" aria-hidden="true" />}
                            Annuler la réservation
                        </AlertDialogAction>
                    )}
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    )
}
