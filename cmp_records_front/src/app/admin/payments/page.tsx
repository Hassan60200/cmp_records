"use client"

import { AlertCircle, Calendar, CreditCard, Loader2, User } from "lucide-react"
import { Badge } from "@/components/ui/badge"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Label } from "@/components/ui/label"
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select"
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table"
import { useAdminPayments } from "@/hooks/useAdminPayments"
import type { AdminPayment } from "@/hooks/useAdminPayments"
import { BOOKING_STATUS_BADGES, dateFormatter, shortDateFormatter, timeFormatter } from "@/lib/bookings"
import { formatCents, formatPrice } from "@/lib/money"
import { PAYMENT_STATUSES, PAYMENT_STATUS_BADGES, isPaymentStatus } from "@/lib/payments"

const formatDateTime = (date: Date): string => `${shortDateFormatter.format(date)} ${timeFormatter.format(date)}`

/** Date la plus parlante selon le statut : payé le, remboursé le, expiré le, ou échéance d'un paiement en attente. */
function paymentDateLabel(payment: AdminPayment): string {
    switch (payment.status) {
        case "paid":
            return payment.paidAt ? `payé le ${formatDateTime(payment.paidAt)}` : ""
        case "refunded":
            return payment.refundedAt ? `remboursé le ${formatDateTime(payment.refundedAt)}` : ""
        case "expired":
            return payment.expiredAt ? `expiré le ${formatDateTime(payment.expiredAt)}` : ""
        case "pending":
            return `à payer avant le ${formatDateTime(payment.expiresAt)}`
    }
}

// Acomptes payés en ligne (Stripe Checkout), lus dans GET /admin/payments ; montants en centimes formatés en euros.
export default function PaymentsPage() {
    const { payments, status, setStatus, isLoading, error, refresh } = useAdminPayments()
    const totalCents = payments.reduce((sum, p) => sum + p.amountCents, 0)

    return (
        <div className="space-y-6">
            <div className="flex items-center justify-center mt-5">
                <p className="text-gray-400 mt-2">Acomptes payés en ligne lors des réservations</p>
            </div>

            <Card className="bg-gray-900/50 border-gray-700">
                <CardHeader>
                    <CardTitle className="text-white">Paiements d&apos;acompte</CardTitle>
                    <CardDescription className="text-gray-400">
                        Les plus récents d&apos;abord. Le reste du prix de la séance est réglé au studio.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-6">
                    <div className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                        <div className="flex items-center gap-2">
                            <Label htmlFor="payment-status-filter" className="text-gray-300 whitespace-nowrap">
                                Statut
                            </Label>
                            <Select
                                value={status ?? "all"}
                                onValueChange={(value) => setStatus(isPaymentStatus(value) ? value : null)}
                            >
                                <SelectTrigger
                                    id="payment-status-filter"
                                    className="w-44 bg-gray-800/50 border-gray-600 text-white focus:border-yellow-400 focus:ring-yellow-400"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent className="bg-gray-800 border-gray-600">
                                    <SelectItem value="all" className="text-white hover:bg-gray-700">
                                        Tous les statuts
                                    </SelectItem>
                                    {PAYMENT_STATUSES.map((s) => (
                                        <SelectItem key={s} value={s} className="text-white hover:bg-gray-700">
                                            {PAYMENT_STATUS_BADGES[s].filterLabel}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        {!isLoading && !error && (
                            <p className="text-sm text-gray-400" aria-live="polite">
                                {payments.length} paiement{payments.length > 1 ? "s" : ""}
                                {/* Total affiché pour un seul statut : additionner payés, expirés et remboursés n'aurait pas de sens */}
                                {status && (
                                    <>
                                        {" "}
                                        · total <span className="font-semibold text-yellow-400">{formatCents(totalCents)}</span>
                                    </>
                                )}
                            </p>
                        )}
                    </div>

                    {error ? (
                        <div
                            role="alert"
                            className="flex flex-wrap items-center gap-3 rounded-lg border border-red-700 bg-red-900/50 p-4 text-red-200"
                        >
                            <AlertCircle className="h-5 w-5" aria-hidden="true" />
                            <span className="flex-1">{error}</span>
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={refresh}
                                className="border-red-600 bg-transparent text-red-200 hover:bg-red-900"
                            >
                                Réessayer
                            </Button>
                        </div>
                    ) : isLoading ? (
                        <p className="flex items-center justify-center py-8 text-gray-400" role="status">
                            <Loader2 className="mr-2 h-4 w-4 animate-spin text-yellow-400" aria-hidden="true" />
                            Chargement des paiements…
                        </p>
                    ) : payments.length === 0 ? (
                        <div className="py-8 text-center">
                            <CreditCard className="mx-auto mb-4 h-10 w-10 text-gray-600" aria-hidden="true" />
                            <p className="text-gray-400">
                                {status ? "Aucun paiement avec ce statut." : "Aucun paiement d'acompte pour le moment."}
                            </p>
                        </div>
                    ) : (
                        <div className="rounded-lg border border-gray-700 overflow-x-auto">
                            <Table>
                                <TableHeader>
                                    <TableRow className="border-gray-700 hover:bg-gray-800/50">
                                        <TableHead className="text-gray-300">Réservation</TableHead>
                                        <TableHead className="text-gray-300">Client</TableHead>
                                        <TableHead className="text-gray-300">Séance</TableHead>
                                        <TableHead className="text-gray-300 text-right">Acompte</TableHead>
                                        <TableHead className="text-gray-300 text-right">Prix de la séance</TableHead>
                                        <TableHead className="text-gray-300">Statut</TableHead>
                                        <TableHead className="text-gray-300">Créé le</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {payments.map((payment) => {
                                        const badge = PAYMENT_STATUS_BADGES[payment.status]
                                        const bookingBadge = BOOKING_STATUS_BADGES[payment.bookingStatus]
                                        return (
                                            <TableRow key={payment.id} className="border-gray-700 hover:bg-gray-800/50">
                                                <TableCell>
                                                    <div className="font-medium text-white">#{payment.bookingId}</div>
                                                    <Badge className={`mt-1 ${bookingBadge.className}`}>{bookingBadge.label}</Badge>
                                                </TableCell>
                                                <TableCell>
                                                    <div className="flex items-center font-medium text-white">
                                                        <User className="mr-2 h-4 w-4" aria-hidden="true" />
                                                        {payment.customerName}
                                                    </div>
                                                    <div className="text-sm text-gray-400">{payment.customerEmail}</div>
                                                </TableCell>
                                                <TableCell>
                                                    <div className="text-white">{payment.serviceLabel}</div>
                                                    <div className="flex items-center text-sm text-gray-400">
                                                        <Calendar className="mr-1.5 h-3 w-3" aria-hidden="true" />
                                                        <span className="capitalize">{dateFormatter.format(payment.bookingStartAt)}</span>
                                                        <span className="ml-1">
                                                            {timeFormatter.format(payment.bookingStartAt)} – {timeFormatter.format(payment.bookingEndAt)}
                                                        </span>
                                                    </div>
                                                </TableCell>
                                                <TableCell className="text-right font-semibold whitespace-nowrap text-yellow-400">
                                                    {formatCents(payment.amountCents)}
                                                </TableCell>
                                                <TableCell className="text-right whitespace-nowrap text-gray-300">
                                                    {formatPrice(payment.bookingPriceCents)}
                                                </TableCell>
                                                <TableCell>
                                                    <Badge className={badge.className}>{badge.label}</Badge>
                                                    <div className="mt-1 text-xs text-gray-500">{paymentDateLabel(payment)}</div>
                                                </TableCell>
                                                <TableCell className="text-gray-300 whitespace-nowrap">
                                                    {formatDateTime(payment.createdAt)}
                                                </TableCell>
                                            </TableRow>
                                        )
                                    })}
                                </TableBody>
                            </Table>
                        </div>
                    )}
                </CardContent>
            </Card>
        </div>
    )
}
