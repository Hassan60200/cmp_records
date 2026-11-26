"use client"

import {useState} from "react"
import {Button} from "@/components/ui/button"
import {Card, CardContent, CardDescription, CardHeader, CardTitle} from "@/components/ui/card"
import {Input} from "@/components/ui/input"
import {Badge} from "@/components/ui/badge"
import {Table, TableBody, TableCell, TableHead, TableHeader, TableRow} from "@/components/ui/table"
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
import {Search, Calendar, Clock, User, AlertCircle, CheckCircle, Loader2, XCircle} from "lucide-react"
import {useAdminBookings} from "@/hooks/useAdminBookings"
import type {AdminBooking} from "@/hooks/useAdminBookings"
import {STATUS_BADGES, dateFormatter, shortDateFormatter, timeFormatter} from "@/lib/bookings"

export default function BookingsPage() {
    const [searchTerm, setSearchTerm] = useState("")
    const {bookings, upcomingCount, pastCount, isLoading, error, refresh, cancelBooking} = useAdminBookings()
    const [toCancel, setToCancel] = useState<AdminBooking | null>(null)
    const [isCancelling, setIsCancelling] = useState(false)
    const [message, setMessage] = useState<{ type: "success" | "error"; text: string } | null>(null)

    const confirmCancel = async () => {
        if (!toCancel) return
        setIsCancelling(true)
        const result = await cancelBooking(toCancel.id)
        setMessage(
            result.ok
                ? {type: "success", text: `Réservation #${toCancel.id} annulée. ${toCancel.clientName} a été prévenu(e) par e-mail.`}
                : {type: "error", text: result.message},
        )
        setIsCancelling(false)
        setToCancel(null)
    }

    const needle = searchTerm.trim().toLowerCase()
    const filteredBookings = needle
        ? bookings.filter((booking) =>
            [booking.clientName, booking.email ?? "", booking.serviceLabel, String(booking.id)]
                .some((value) => value.toLowerCase().includes(needle)),
        )
        : bookings

    if (error) {
        return (
            <div className="min-h-screen bg-black text-white flex items-center justify-center p-4">
                <Card className="bg-gray-900/50 border-gray-700 backdrop-blur-sm">
                    <CardContent className="p-8 text-center">
                        <AlertCircle className="h-12 w-12 text-red-500 mb-4 mx-auto"/>
                        <h2 className="text-lg font-semibold">Erreur de chargement</h2>
                        <p className="text-sm text-gray-400 mt-2">{error}</p>
                        <Button
                            variant="outline"
                            className="mt-6 border-gray-600 text-gray-300 hover:bg-gray-800 hover:text-yellow-400"
                            onClick={refresh}
                        >
                            Réessayer
                        </Button>
                    </CardContent>
                </Card>
            </div>
        )
    }

    if (isLoading) {
        return (
            <div className="min-h-screen bg-black text-white flex items-center justify-center p-4">
                <Card className="bg-gray-900/50 border-gray-700 backdrop-blur-sm">
                    <CardContent className="p-8 text-center">
                        <div className="animate-spin h-12 w-12 border-4 border-yellow-400 border-t-transparent rounded-full mx-auto mb-4"></div>
                        <h2 className="text-lg font-semibold">Chargement des réservations...</h2>
                    </CardContent>
                </Card>
            </div>
        )
    }

    const percent = (count: number) => (bookings.length ? Math.round((count / bookings.length) * 100) : 0)

    return (
        <div className="space-y-6">
            {/* Header */}
            <div className="flex items-center justify-center mt-5">
                <div>
                    <h1 className="text-3xl font-bold text-white">Gestion des réservations</h1>
                    <p className="text-gray-400 mt-2">Planifiez et gérez toutes les sessions de studio</p>
                </div>
            </div>

            {message && (
                <div
                    className={`p-4 rounded-lg border flex items-center ${
                        message.type === "success"
                            ? "bg-green-900/50 border-green-700 text-green-200"
                            : "bg-red-900/50 border-red-700 text-red-200"
                    }`}
                >
                    {message.type === "success" ? <CheckCircle className="h-5 w-5 mr-2"/> : <AlertCircle className="h-5 w-5 mr-2"/>}
                    {message.text}
                </div>
            )}

            {/* Stats Cards */}
            <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">Total réservations</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-white">{bookings.length}</div>
                    </CardContent>
                </Card>

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">À venir</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-green-400">{upcomingCount}</div>
                        <p className="text-xs text-green-400">{percent(upcomingCount)}% du total</p>
                    </CardContent>
                </Card>

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">Passées</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-gray-300">{pastCount}</div>
                        <p className="text-xs text-gray-400">{percent(pastCount)}% du total</p>
                    </CardContent>
                </Card>
            </div>

            {/* Bookings List */}
            <Card className="bg-gray-900/50 border-gray-700">
                <CardHeader>
                    <CardTitle className="text-white">Réservations</CardTitle>
                    <CardDescription className="text-gray-400">Gérez toutes les réservations de studio</CardDescription>
                </CardHeader>
                <CardContent>
                    <div className="flex items-center space-x-4 mb-6">
                        <div className="relative flex-1">
                            <Search
                                className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 h-4 w-4"/>
                            <Input
                                placeholder="Rechercher par n°, client, email ou service..."
                                value={searchTerm}
                                onChange={(e) => setSearchTerm(e.target.value)}
                                className="pl-10 bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400"
                            />
                        </div>
                    </div>

                    {/* Bookings Table */}
                    <div className="rounded-lg border border-gray-700 overflow-hidden">
                        <Table>
                            <TableHeader>
                                <TableRow className="border-gray-700 hover:bg-gray-800/50">
                                    <TableHead className="text-gray-300">N° de réservation</TableHead>
                                    <TableHead className="text-gray-300">Client</TableHead>
                                    <TableHead className="text-gray-300">Service</TableHead>
                                    <TableHead className="text-gray-300">Date & Heure</TableHead>
                                    <TableHead className="text-gray-300">Durée</TableHead>
                                    <TableHead className="text-gray-300">Statut</TableHead>
                                    <TableHead className="text-gray-300">Réservé le</TableHead>
                                    <TableHead className="text-gray-300">Actions</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {filteredBookings.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={8} className="text-center text-gray-400 py-6">
                                            {bookings.length === 0 ? "Aucune réservation pour le moment." : "Aucune réservation ne correspond à la recherche."}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    filteredBookings.map((booking) => {
                                        const badge = STATUS_BADGES[booking.status]

                                        return (
                                            <TableRow key={booking.id} className="border-gray-700 hover:bg-gray-800/50">
                                                <TableCell className="font-medium text-white">#{booking.id}</TableCell>
                                                <TableCell>
                                                    <div>
                                                        <div className="font-medium text-white flex items-center">
                                                            <User className="mr-2 h-4 w-4"/>
                                                            {booking.clientName}
                                                        </div>
                                                        {booking.email && <div className="text-sm text-gray-400">{booking.email}</div>}
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    <Badge className="bg-blue-900/50 text-blue-300 border-blue-700">{booking.serviceLabel}</Badge>
                                                </TableCell>
                                                <TableCell>
                                                    <div className="space-y-1">
                                                        <div className="flex items-center text-gray-300">
                                                            <Calendar className="mr-2 h-3 w-3"/>
                                                            <span className="text-sm capitalize">{dateFormatter.format(booking.startAt)}</span>
                                                        </div>
                                                        <div className="flex items-center text-gray-300">
                                                            <Clock className="mr-2 h-3 w-3"/>
                                                            <span className="text-sm">
                                                                {timeFormatter.format(booking.startAt)} – {timeFormatter.format(booking.endAt)}
                                                            </span>
                                                        </div>
                                                    </div>
                                                </TableCell>
                                                <TableCell className="text-gray-300">{booking.duration}</TableCell>
                                                <TableCell>
                                                    <Badge className={badge.className}>{badge.label}</Badge>
                                                </TableCell>
                                                <TableCell className="text-gray-300">{shortDateFormatter.format(booking.createdAt)}</TableCell>
                                                <TableCell>
                                                    {booking.status === "upcoming" && (
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() => setToCancel(booking)}
                                                            className="border-red-600 text-red-400 hover:bg-red-900/50 hover:text-red-300 bg-transparent"
                                                        >
                                                            <XCircle className="mr-1 h-3 w-3"/>
                                                            Annuler
                                                        </Button>
                                                    )}
                                                </TableCell>
                                            </TableRow>
                                        )
                                    })
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            {/* Confirmation d'annulation */}
            <AlertDialog open={toCancel !== null} onOpenChange={(open) => !open && !isCancelling && setToCancel(null)}>
                <AlertDialogContent className="bg-gray-900 border-gray-700 text-white">
                    <AlertDialogHeader>
                        <AlertDialogTitle>Annuler la réservation #{toCancel?.id} ?</AlertDialogTitle>
                        <AlertDialogDescription className="text-gray-400">
                            {toCancel && (
                                <>
                                    {toCancel.serviceLabel} pour {toCancel.clientName}, le{" "}
                                    {dateFormatter.format(toCancel.startAt)} de {timeFormatter.format(toCancel.startAt)} à{" "}
                                    {timeFormatter.format(toCancel.endAt)}.
                                    <br/>
                                    La réservation sera supprimée, le créneau libéré et le client prévenu par e-mail.
                                    Cette action est irréversible.
                                </>
                            )}
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel
                            disabled={isCancelling}
                            className="border-gray-600 text-gray-300 hover:bg-gray-800 bg-transparent"
                        >
                            Retour
                        </AlertDialogCancel>
                        <AlertDialogAction
                            disabled={isCancelling}
                            onClick={(e) => {
                                e.preventDefault() // garder la fenêtre ouverte pendant l'appel
                                void confirmCancel()
                            }}
                            className="bg-red-600 text-white hover:bg-red-700"
                        >
                            {isCancelling && <Loader2 className="mr-2 h-4 w-4 animate-spin"/>}
                            Annuler la réservation
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </div>
    )
}
