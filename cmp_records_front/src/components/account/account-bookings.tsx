"use client"

import { useId, useState } from "react"
import Link from "next/link"
import { AlertCircle, Calendar, CalendarCheck, CalendarPlus, CheckCircle, Clock, Euro, Loader2, XCircle } from "lucide-react"
import { Badge } from "@/components/ui/badge"
import { Button } from "@/components/ui/button"
import { CancelBookingDialog } from "@/components/account/cancel-booking-dialog"
import { ServiceIcon } from "@/components/services/service-icon"
import { useAuth } from "@/hooks/useAuth"
import { useUserBookings } from "@/hooks/useUserBookings"
import type { UserBooking } from "@/hooks/useUserBookings"
import {
    BOOKING_STATUS_BADGES,
    TIMING_BADGES,
    canAddToCalendar,
    canCustomerCancel,
    dateFormatter,
    shortDateFormatter,
    timeFormatter,
} from "@/lib/bookings"
import { buildBookingIcs, bookingIcsFileName } from "@/lib/ics"
import { downloadTextFile } from "@/lib/download"
import { formatPrice } from "@/lib/money"

/** Réservations du client connecté (à venir puis passées), avec annulation. */
export function AccountBookings() {
    const { user } = useAuth()
    const { bookings, isLoading, error, refresh, cancelBooking } = useUserBookings(user?.id)
    const [toCancel, setToCancel] = useState<UserBooking | null>(null)
    const [isCancelling, setIsCancelling] = useState(false)
    const [cancelError, setCancelError] = useState<string | null>(null)
    const [successMessage, setSuccessMessage] = useState<string | null>(null)
    const [calendarError, setCalendarError] = useState<string | null>(null)

    const upcoming = bookings.filter((b) => b.timing === "upcoming")
    const past = bookings.filter((b) => b.timing === "past")

    // Fichier .ics généré dans le navigateur (aucun appel réseau)
    const addToCalendar = (booking: UserBooking) => {
        setCalendarError(null)
        try {
            const content = buildBookingIcs(
                {
                    bookingId: booking.id,
                    serviceLabel: booking.serviceLabel,
                    start: booking.startAtWallClock,
                    end: booking.endAtWallClock,
                    description: `Réservation #${booking.id} : ${booking.serviceLabel} (${booking.duration}) au studio CMP Records. Prix : ${formatPrice(booking.priceCents)}.`,
                },
                new Date(),
            )
            downloadTextFile(content, bookingIcsFileName(booking.id), "text/calendar;charset=utf-8")
        } catch (err) {
            console.error("Erreur de génération du fichier d'agenda :", err)
            setCalendarError("Impossible de générer le fichier d'agenda pour cette réservation.")
        }
    }

    const openCancelDialog = (booking: UserBooking) => {
        setCancelError(null)
        setSuccessMessage(null)
        setToCancel(booking)
    }

    const closeCancelDialog = () => {
        if (isCancelling) return
        setToCancel(null)
        setCancelError(null)
    }

    const confirmCancel = async () => {
        if (!toCancel) return
        setIsCancelling(true)
        setCancelError(null)
        const result = await cancelBooking(toCancel.id)
        setIsCancelling(false)
        if (result.ok) {
            setSuccessMessage(`Votre réservation #${toCancel.id} a bien été annulée.`)
            setToCancel(null)
        } else {
            setCancelError(result.message)
        }
    }

    return (
        <div className="space-y-8">
            <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 className="text-3xl font-bold text-white">Mes réservations</h1>
                    <p className="mt-1 text-sm text-gray-400">
                        Vous pouvez annuler une réservation jusqu&apos;à 48 h avant le début de la séance. Au-delà,
                        contactez le studio.
                    </p>
                </div>
                <Button asChild className="bg-yellow-400 text-black hover:bg-yellow-500">
                    <Link href="/booking">
                        <CalendarPlus className="h-4 w-4" aria-hidden="true" />
                        Nouvelle réservation
                    </Link>
                </Button>
            </div>

            {successMessage && (
                <div
                    role="status"
                    className="flex items-center rounded-lg border border-green-700 bg-green-900/50 p-4 text-green-200"
                >
                    <CheckCircle className="mr-2 h-5 w-5" aria-hidden="true" />
                    {successMessage}
                </div>
            )}

            {calendarError && (
                <div
                    role="alert"
                    className="flex items-center rounded-lg border border-red-700 bg-red-900/50 p-4 text-red-200"
                >
                    <AlertCircle className="mr-2 h-5 w-5" aria-hidden="true" />
                    {calendarError}
                </div>
            )}

            {isLoading ? (
                <p className="flex items-center text-gray-400" role="status">
                    <Loader2 className="mr-2 h-4 w-4 animate-spin" aria-hidden="true" />
                    Chargement de vos réservations…
                </p>
            ) : error ? (
                <div
                    role="alert"
                    className="flex flex-wrap items-center gap-3 rounded-lg border border-red-700 bg-red-900/50 p-4 text-red-200"
                >
                    <AlertCircle className="h-5 w-5" aria-hidden="true" />
                    <span className="flex-1">{error}</span>
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => void refresh()}
                        className="border-red-600 bg-transparent text-red-200 hover:bg-red-900"
                    >
                        Réessayer
                    </Button>
                </div>
            ) : (
                <>
                    <BookingSection
                        title="À venir"
                        emptyText="Aucune séance à venir."
                        bookings={upcoming}
                        onCancel={openCancelDialog}
                        onAddToCalendar={addToCalendar}
                    />
                    <BookingSection
                        title="Passées"
                        emptyText="Aucune séance passée."
                        bookings={past}
                        onCancel={openCancelDialog}
                        onAddToCalendar={addToCalendar}
                    />
                </>
            )}

            <CancelBookingDialog
                booking={toCancel}
                isCancelling={isCancelling}
                error={cancelError}
                onClose={closeCancelDialog}
                onConfirm={() => void confirmCancel()}
            />
        </div>
    )
}

interface BookingSectionProps {
    title: string
    emptyText: string
    bookings: UserBooking[]
    onCancel: (booking: UserBooking) => void
    onAddToCalendar: (booking: UserBooking) => void
}

function BookingSection({ title, emptyText, bookings, onCancel, onAddToCalendar }: BookingSectionProps) {
    const headingId = useId()
    return (
        <section aria-labelledby={headingId} className="space-y-3">
            <h2 id={headingId} className="text-xl font-semibold text-white">
                {title} <span className="text-sm font-normal text-gray-500">({bookings.length})</span>
            </h2>
            {bookings.length === 0 ? (
                <p className="rounded-lg border border-dashed border-gray-800 p-6 text-center text-gray-400">
                    {emptyText}
                </p>
            ) : (
                <ul className="space-y-3">
                    {bookings.map((booking) => (
                        <li key={booking.id}>
                            <BookingCard booking={booking} onCancel={onCancel} onAddToCalendar={onAddToCalendar} />
                        </li>
                    ))}
                </ul>
            )}
        </section>
    )
}

interface BookingCardProps {
    booking: UserBooking
    onCancel: (booking: UserBooking) => void
    onAddToCalendar: (booking: UserBooking) => void
}

function BookingCard({ booking, onCancel, onAddToCalendar }: BookingCardProps) {
    const statusBadge = BOOKING_STATUS_BADGES[booking.status]
    const timingBadge = TIMING_BADGES[booking.timing]
    const isCancelled = booking.status === "cancelled"

    return (
        <article
            className="flex flex-col gap-4 rounded-lg border border-gray-800 bg-gray-900/50 p-4 sm:flex-row sm:items-center sm:justify-between"
            aria-label={`Réservation #${booking.id}`}
        >
            <div className="space-y-2">
                <div className="flex items-center gap-2 text-yellow-400">
                    <ServiceIcon slug={booking.serviceSlug} className="h-4 w-4" />
                    <span className="font-medium text-white">{booking.serviceLabel}</span>
                    <span className="text-xs text-gray-500">#{booking.id}</span>
                </div>
                <div className="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-gray-300">
                    <span className="flex items-center capitalize">
                        <Calendar className="mr-1.5 h-3.5 w-3.5" aria-hidden="true" />
                        {dateFormatter.format(booking.startAt)}
                    </span>
                    <span className="flex items-center">
                        <Clock className="mr-1.5 h-3.5 w-3.5" aria-hidden="true" />
                        {timeFormatter.format(booking.startAt)} – {timeFormatter.format(booking.endAt)} ({booking.duration})
                    </span>
                    <span className="flex items-center">
                        <Euro className="mr-1.5 h-3.5 w-3.5" aria-hidden="true" />
                        <span className="sr-only">Prix : </span>
                        {formatPrice(booking.priceCents)}
                        {booking.priceCents !== null && booking.priceCents > 0 && " TTC"}
                    </span>
                </div>
                <div className="flex flex-wrap items-center gap-2 text-xs text-gray-500">
                    <Badge className={statusBadge.className}>{statusBadge.label}</Badge>
                    {!isCancelled && <Badge className={timingBadge.className}>{timingBadge.label}</Badge>}
                    {booking.cancelledAt && <span>annulée le {shortDateFormatter.format(booking.cancelledAt)}</span>}
                    <span>réservée le {shortDateFormatter.format(booking.createdAt)}</span>
                </div>
            </div>
            <div className="flex flex-wrap gap-2 sm:justify-end">
                {canAddToCalendar(booking) && (
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => onAddToCalendar(booking)}
                        aria-label={`Ajouter la réservation #${booking.id} à mon agenda (fichier .ics)`}
                        className="border-yellow-400/60 bg-transparent text-yellow-400 hover:bg-yellow-400/10 hover:text-yellow-300"
                    >
                        <CalendarCheck className="h-3.5 w-3.5" aria-hidden="true" />
                        Ajouter à mon agenda
                    </Button>
                )}
                {canCustomerCancel(booking) && (
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => onCancel(booking)}
                        aria-label={`Annuler la réservation #${booking.id}`}
                        className="border-red-600 bg-transparent text-red-400 hover:bg-red-900/50 hover:text-red-300"
                    >
                        <XCircle className="h-3.5 w-3.5" aria-hidden="true" />
                        Annuler
                    </Button>
                )}
            </div>
        </article>
    )
}
