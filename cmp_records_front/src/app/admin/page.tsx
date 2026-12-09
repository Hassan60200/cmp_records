"use client"

import { AlertCircle, CalendarClock, CircleHelp, Clock, CreditCard, Euro, Loader2, Mail, TrendingUp, UserPlus, XCircle } from "lucide-react"
import type { LucideIcon } from "lucide-react"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table"
import { Badge } from "@/components/ui/badge"
import { MonthlyBookingsChart, MonthlyRevenueChart, ServiceHoursChart } from "@/components/admin/stats-charts"
import { STATS_PERIOD_MONTHS, statsPeriodLabel, useAdminStats } from "@/hooks/useAdminStats"
import type { AdminStats } from "@/hooks/useAdminStats"
import { dateFormatter, parseApiDate, shortDateFormatter, timeFormatter } from "@/lib/bookings"
import { formatCents } from "@/lib/money"
import { cn } from "@/lib/utils"

const numberFormatter = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 2 })
const monthFormatter = new Intl.DateTimeFormat("fr-FR", { month: "short", year: "numeric" })
const DAY_NAMES = ["Lundi", "Mardi", "Mercredi", "Jeudi", "Vendredi", "Samedi", "Dimanche"]

// "2026-03" -> "mars 2026" (lu en heure locale)
const formatMonth = (month: string): string => {
    const [year, m] = month.split("-").map(Number)
    return monthFormatter.format(new Date(year, m - 1, 1))
}

// "2026-03-01" -> "01/03/2026"
const formatDay = (day: string): string => shortDateFormatter.format(parseApiDate(`${day} 00:00:00`))

// Période réellement renvoyée par le back : « décembre 2026, du 01/12/2026 au 31/12/2026 » pour un mois entier
const periodDescription = ({ from, to }: AdminStats["period"]): string => {
    const range = `du ${formatDay(from)} au ${formatDay(to)}`
    if (from.slice(0, 7) !== to.slice(0, 7)) return range.charAt(0).toUpperCase() + range.slice(1)
    const [year, m] = from.split("-").map(Number)
    const monthName = new Intl.DateTimeFormat("fr-FR", { month: "long", year: "numeric" }).format(new Date(year, m - 1, 1))
    return `${monthName.charAt(0).toUpperCase()}${monthName.slice(1)}, ${range}`
}

const formatHours = (hours: number): string => `${numberFormatter.format(hours)} h`

const plural = (count: number, singular: string, pluralForm: string): string =>
    `${count} ${count > 1 ? pluralForm : singular}`

const unpricedLabel = (count: number): string => plural(count, "réservation sans tarif", "réservations sans tarif")

// Détail de la carte « Acomptes encaissés » (montant net = payés − remboursés)
const depositsHint = (totals: AdminStats["totals"]): string => {
    const parts = [`${formatCents(totals.depositsCollectedCents)} payés en ligne`]
    if (totals.depositsRefundedCents > 0) parts.push(`${formatCents(totals.depositsRefundedCents)} remboursés`)
    if (totals.unpaidExpiredBookings > 0)
        parts.push(plural(totals.unpaidExpiredBookings, "réservation non payée à temps", "réservations non payées à temps"))
    return `${parts.join(" · ")}. Net, par mois de séance.`
}

function KpiCard({
    title,
    value,
    hint,
    icon: Icon,
    highlight = false,
}: {
    title: string
    value: string
    hint?: string
    icon: LucideIcon
    highlight?: boolean
}) {
    return (
        <Card className="bg-gray-900/50 border-gray-700">
            <CardHeader className="pb-2 flex flex-row items-center justify-between space-y-0">
                <CardTitle className="text-sm font-medium text-gray-400">{title}</CardTitle>
                <Icon className="h-4 w-4 text-gray-500" aria-hidden="true" />
            </CardHeader>
            <CardContent>
                <div className={cn("text-2xl font-bold", highlight ? "text-yellow-400" : "text-white")}>{value}</div>
                {hint && <p className="text-xs text-gray-500 mt-1">{hint}</p>}
            </CardContent>
        </Card>
    )
}

function EmptyChart({ message }: { message: string }) {
    return <p className="h-72 flex items-center justify-center text-sm text-gray-400">{message}</p>
}

function Dashboard({ stats }: { stats: AdminStats }) {
    const { totals } = stats
    const hasBookings = totals.confirmedBookings + totals.cancelledBookings > 0
    const serviceSlices = stats.services
        .filter((s) => s.bookedHours > 0)
        .map((s) => ({ label: s.active ? s.name : `${s.name} (inactif)`, hours: s.bookedHours }))
    const hasRevenue = stats.monthly.some((m) => m.revenueCents > 0)

    return (
        <>
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <KpiCard
                    title="Réservations confirmées"
                    value={String(totals.confirmedBookings)}
                    hint={totals.pendingBookings > 0 ? `${totals.pendingBookings} en attente` : undefined}
                    icon={CalendarClock}
                    highlight
                />
                <KpiCard title="Heures réservées" value={formatHours(totals.bookedHours)} icon={Clock} />
                <KpiCard
                    title="Taux d'annulation"
                    value={`${numberFormatter.format(totals.cancellationRate)} %`}
                    hint={`${totals.cancelledBookings} annulation${totals.cancelledBookings > 1 ? "s" : ""}`}
                    icon={XCircle}
                />
                <KpiCard
                    title="Nouveaux clients"
                    value={String(totals.newCustomers)}
                    hint="Comptés depuis l'ajout de la date d'inscription"
                    icon={UserPlus}
                />
                <KpiCard title="Messages non lus" value={String(totals.unreadMessages)} icon={Mail} />
                <KpiCard
                    title="Chiffre d'affaires"
                    value={formatCents(totals.revenueCents)}
                    hint="Réservations confirmées, prix TTC figés à la réservation"
                    icon={Euro}
                    highlight
                />
                <KpiCard
                    title="Acomptes encaissés"
                    value={formatCents(totals.depositsNetCents)}
                    hint={depositsHint(totals)}
                    icon={CreditCard}
                    highlight
                />
                <KpiCard
                    title="Réservations sans tarif"
                    value={String(totals.unpricedBookings)}
                    hint="Confirmées sur un service sans tarif : non comptées dans le chiffre d'affaires"
                    icon={CircleHelp}
                />
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <Card className="bg-gray-900/50 border-gray-700 lg:col-span-2">
                    <CardHeader>
                        <CardTitle className="text-white">Réservations par mois</CardTitle>
                        <CardDescription className="text-gray-400">Confirmées et annulées, par mois de séance</CardDescription>
                    </CardHeader>
                    <CardContent>
                        {hasBookings ? (
                            <MonthlyBookingsChart
                                points={stats.monthly.map((m) => ({
                                    label: formatMonth(m.month),
                                    confirmed: m.confirmedBookings,
                                    cancelled: m.cancelledBookings,
                                }))}
                                ariaLabel={`Réservations par mois : ${stats.monthly
                                    .map((m) => `${formatMonth(m.month)}, ${m.confirmedBookings} confirmées, ${m.cancelledBookings} annulées`)
                                    .join(" ; ")}`}
                            />
                        ) : (
                            <EmptyChart message="Aucune réservation sur la période." />
                        )}
                    </CardContent>
                </Card>

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader>
                        <CardTitle className="text-white">Heures par service</CardTitle>
                        <CardDescription className="text-gray-400">Réservations confirmées</CardDescription>
                    </CardHeader>
                    <CardContent>
                        {serviceSlices.length > 0 ? (
                            <ServiceHoursChart
                                slices={serviceSlices}
                                ariaLabel={`Heures réservées par service : ${serviceSlices
                                    .map((s) => `${s.label}, ${formatHours(s.hours)}`)
                                    .join(" ; ")}`}
                            />
                        ) : (
                            <EmptyChart message="Aucune heure réservée sur la période." />
                        )}
                    </CardContent>
                </Card>
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <Card className="bg-gray-900/50 border-gray-700 lg:col-span-2">
                    <CardHeader>
                        <CardTitle className="text-white">Chiffre d&apos;affaires par mois</CardTitle>
                        <CardDescription className="text-gray-400">
                            Réservations confirmées, par mois de séance (prix TTC figés)
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        {hasRevenue ? (
                            <MonthlyRevenueChart
                                points={stats.monthly.map((m) => ({ label: formatMonth(m.month), revenueCents: m.revenueCents }))}
                                ariaLabel={`Chiffre d'affaires par mois : ${stats.monthly
                                    .map(
                                        (m) =>
                                            `${formatMonth(m.month)}, ${formatCents(m.revenueCents)}${
                                                m.unpricedBookings > 0 ? `, ${unpricedLabel(m.unpricedBookings)}` : ""
                                            }`,
                                    )
                                    .join(" ; ")}`}
                            />
                        ) : (
                            <EmptyChart
                                message={
                                    totals.unpricedBookings > 0
                                        ? `Aucun chiffre d'affaires sur la période (${unpricedLabel(totals.unpricedBookings)}).`
                                        : "Aucun chiffre d'affaires sur la période."
                                }
                            />
                        )}
                    </CardContent>
                </Card>

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader>
                        <CardTitle className="text-white">Par service</CardTitle>
                        <CardDescription className="text-gray-400">
                            Réservations confirmées et chiffre d&apos;affaires sur la période
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        {stats.services.length === 0 ? (
                            <p className="text-sm text-gray-400 py-6 text-center">Aucun service.</p>
                        ) : (
                            <ul className="divide-y divide-gray-800">
                                {stats.services.map((service) => (
                                    <li key={service.service} className="py-3 text-sm">
                                        <div className="flex items-center justify-between gap-3">
                                            <span className="flex items-center gap-2 font-medium text-white">
                                                {service.name}
                                                {!service.active && (
                                                    <Badge className="bg-gray-800 text-gray-400 border-gray-600">Inactif</Badge>
                                                )}
                                            </span>
                                            <span className="whitespace-nowrap font-semibold text-yellow-400">
                                                {formatCents(service.revenueCents)}
                                            </span>
                                        </div>
                                        <p className="mt-1 text-xs text-gray-400">
                                            {plural(service.confirmedBookings, "réservation confirmée", "réservations confirmées")} ·{" "}
                                            {formatHours(service.bookedHours)}
                                            {service.unpricedBookings > 0 && ` · ${unpricedLabel(service.unpricedBookings)}`}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <Card className="bg-gray-900/50 border-gray-700 lg:col-span-2">
                    <CardHeader>
                        <CardTitle className="text-white">Prochaines réservations</CardTitle>
                        <CardDescription className="text-gray-400">
                            Les 5 prochaines séances confirmées, quelle que soit la période
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        {stats.upcomingBookings.length === 0 ? (
                            <p className="text-sm text-gray-400 py-6 text-center">Aucune séance à venir.</p>
                        ) : (
                            <div className="rounded-lg border border-gray-700 overflow-hidden">
                                <Table>
                                    <TableHeader>
                                        <TableRow className="border-gray-700 hover:bg-gray-800/50">
                                            <TableHead className="text-gray-300">N°</TableHead>
                                            <TableHead className="text-gray-300">Client</TableHead>
                                            <TableHead className="text-gray-300">Service</TableHead>
                                            <TableHead className="text-gray-300">Date</TableHead>
                                            <TableHead className="text-gray-300">Horaire</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {stats.upcomingBookings.map((booking) => {
                                            const startAt = parseApiDate(booking.startAt)
                                            const endAt = parseApiDate(booking.endAt)
                                            return (
                                                <TableRow key={booking.id} className="border-gray-700 hover:bg-gray-800/50">
                                                    <TableCell className="font-medium text-white">#{booking.id}</TableCell>
                                                    <TableCell className="text-white">{booking.customerName || "Client supprimé"}</TableCell>
                                                    <TableCell className="text-gray-300">{booking.serviceName || booking.service}</TableCell>
                                                    <TableCell className="text-gray-300">{dateFormatter.format(startAt)}</TableCell>
                                                    <TableCell className="text-gray-300">
                                                        {timeFormatter.format(startAt)} – {timeFormatter.format(endAt)}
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

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader>
                        <CardTitle className="text-white flex items-center gap-2">
                            <TrendingUp className="h-4 w-4 text-yellow-400" aria-hidden="true" />
                            Créneaux les plus demandés
                        </CardTitle>
                        <CardDescription className="text-gray-400">Réservations confirmées sur la période</CardDescription>
                    </CardHeader>
                    <CardContent>
                        {stats.popularSlots.length === 0 ? (
                            <p className="text-sm text-gray-400 py-6 text-center">Pas encore assez de données.</p>
                        ) : (
                            <ol className="space-y-3">
                                {stats.popularSlots.map((slot) => (
                                    <li
                                        key={`${slot.dayOfWeek}-${slot.startHour}`}
                                        className="flex items-center justify-between text-sm"
                                    >
                                        <span className="text-white">
                                            {DAY_NAMES[slot.dayOfWeek - 1] ?? "?"} {slot.startHour}h – {slot.endHour}h
                                        </span>
                                        <span className="text-gray-400">
                                            {slot.confirmedBookings} réservation{slot.confirmedBookings > 1 ? "s" : ""}
                                        </span>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    )
}

export default function AdminDashboardPage() {
    const { stats, months, setMonths, isLoading, error, refresh } = useAdminStats()

    return (
        <div className="space-y-6 p-4 md:p-6">
            <div className="flex flex-col gap-4 md:flex-row md:items-end md:justify-between mt-5">
                <div>
                    <p className="text-gray-400 mt-2">
                        {stats ? periodDescription(stats.period) : "Activité du studio"}
                    </p>
                </div>
                <div className="flex items-center gap-3">
                    {isLoading && stats && (
                        <Loader2 className="h-4 w-4 animate-spin text-yellow-400" aria-label="Mise à jour en cours" />
                    )}
                    <div role="group" aria-label="Période" className="flex rounded-lg border border-gray-700 p-1">
                        {STATS_PERIOD_MONTHS.map((option) => (
                            <Button
                                key={option}
                                type="button"
                                size="sm"
                                variant="ghost"
                                aria-pressed={months === option}
                                onClick={() => setMonths(option)}
                                className={cn(
                                    "text-gray-300 hover:bg-gray-800 hover:text-yellow-400",
                                    months === option && "bg-yellow-400 text-black hover:bg-yellow-300 hover:text-black",
                                )}
                            >
                                {statsPeriodLabel(option)}
                            </Button>
                        ))}
                    </div>
                </div>
            </div>

            {error && (
                <div
                    role="alert"
                    className="p-4 rounded-lg border flex flex-wrap items-center gap-3 bg-red-900/50 border-red-700 text-red-200"
                >
                    <AlertCircle className="h-5 w-5" aria-hidden="true" />
                    <span className="flex-1">{error}</span>
                    <Button
                        variant="outline"
                        size="sm"
                        className="border-red-700 bg-transparent text-red-100 hover:bg-red-900"
                        onClick={refresh}
                    >
                        Réessayer
                    </Button>
                </div>
            )}

            {!stats && isLoading && (
                <Card className="bg-gray-900/50 border-gray-700">
                    <CardContent className="p-8 text-center text-white" role="status">
                        <div className="animate-spin h-12 w-12 border-4 border-yellow-400 border-t-transparent rounded-full mx-auto mb-4"></div>
                        <h2 className="text-lg font-semibold">Chargement des statistiques...</h2>
                    </CardContent>
                </Card>
            )}

            {stats && (
                <div className={cn("space-y-6 transition-opacity", isLoading && "opacity-60")} aria-busy={isLoading}>
                    <Dashboard stats={stats} />
                </div>
            )}
        </div>
    )
}
