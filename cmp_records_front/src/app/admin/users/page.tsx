"use client"

import { useState } from "react"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Badge } from "@/components/ui/badge"
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table"
import { AlertCircle, Search, Edit, Trash2, Mail, Phone } from "lucide-react"
import { formatRegistrationDate, isAdminUser, useAdminUsers } from "@/hooks/useAdminUsers"
import type { AdminUser } from "@/hooks/useAdminUsers"

const ROLE_BADGES = {
    admin: { label: "Administrateur", className: "bg-purple-900/50 text-purple-300 border-purple-700" },
    customer: { label: "Client", className: "bg-blue-900/50 text-blue-300 border-blue-700" },
} as const

const fullName = (user: AdminUser): string => `${user.firstName} ${user.lastName}`.trim() || user.email

const TABLE_COLUMNS = 6

const pluralize = (count: number, singular: string, plural: string): string => (count > 1 ? plural : singular)

const unknownDateHint = (count: number): string =>
    count > 0
        ? `Mois en cours, heure de Paris ; ${count} ${pluralize(count, "compte", "comptes")} à date inconnue non ${pluralize(count, "compté", "comptés")}`
        : "Mois en cours, heure de Paris ; comptes à date inconnue non comptés"

function RegistrationDate({ createdAt }: { createdAt: string | null }) {
    const formatted = formatRegistrationDate(createdAt)
    return formatted ? (
        <time dateTime={createdAt?.slice(0, 10)}>{formatted}</time>
    ) : (
        <span className="text-gray-500">Date inconnue</span>
    )
}

function BookingCounts({ user }: { user: AdminUser }) {
    const { bookingsCount, cancelledBookingsCount } = user
    return (
        <div>
            <div className="text-white">
                {bookingsCount}
                <span className="sr-only"> {pluralize(bookingsCount, "réservation", "réservations")}</span>
            </div>
            {cancelledBookingsCount > 0 && (
                <div className="text-xs text-gray-500">
                    +{cancelledBookingsCount} {pluralize(cancelledBookingsCount, "annulée", "annulées")}
                </div>
            )}
        </div>
    )
}

function StatCard({ title, value, hint }: { title: string; value: string; hint?: string }) {
    return (
        <Card className="bg-gray-900/50 border-gray-700">
            <CardHeader className="pb-2">
                <CardTitle className="text-sm font-medium text-gray-400">{title}</CardTitle>
            </CardHeader>
            <CardContent>
                <div className="text-2xl font-bold text-white">{value}</div>
                {hint && <p className="text-xs text-gray-500 mt-1">{hint}</p>}
            </CardContent>
        </Card>
    )
}

export default function UsersPage() {
    const [searchTerm, setSearchTerm] = useState("")
    const { users, adminCount, customerCount, newThisMonthCount, unknownDateCount, isLoading, error, refresh } =
        useAdminUsers()

    const needle = searchTerm.trim().toLowerCase()
    const filteredUsers = needle
        ? users.filter((user) =>
              [user.firstName, user.lastName, user.email, user.cellPhone].some((value) =>
                  value.toLowerCase().includes(needle),
              ),
          )
        : users

    // Pendant le chargement ou après une erreur, aucun chiffre n'est affiché (pas de 0 trompeur)
    const count = (value: number): string => (isLoading || error ? "—" : String(value))

    return (
        <div className="space-y-6">
            {/* Header */}
            <div className="flex items-center justify-center mt-5">
                <div>
                    <p className="text-gray-400 mt-2">Gérez les comptes utilisateurs de votre plateforme</p>
                </div>
            </div>

            {/* Stats Cards : calculées sur la liste renvoyée par GET /admin/users */}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6" aria-busy={isLoading}>
                <StatCard title="Total comptes" value={count(users.length)} hint="Comptes supprimés exclus" />
                <StatCard title="Clients" value={count(customerCount)} />
                <StatCard title="Administrateurs" value={count(adminCount)} />
                <StatCard
                    title="Nouveaux ce mois"
                    value={count(newThisMonthCount)}
                    hint={isLoading || error ? "Mois en cours, heure de Paris" : unknownDateHint(unknownDateCount)}
                />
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

            {/* Search and Filters */}
            <Card className="bg-gray-900/50 border-gray-700">
                <CardHeader>
                    <CardTitle className="text-white">Liste des utilisateurs</CardTitle>
                    <CardDescription className="text-gray-400">
                        Recherchez et gérez tous les utilisateurs inscrits
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div className="flex items-center space-x-4 mb-6">
                        <div className="relative flex-1">
                            <Search
                                className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 h-4 w-4"
                                aria-hidden="true"
                            />
                            <Input
                                aria-label="Rechercher un utilisateur"
                                placeholder="Rechercher par nom, email ou téléphone..."
                                value={searchTerm}
                                onChange={(e) => setSearchTerm(e.target.value)}
                                className="pl-10 bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400"
                            />
                        </div>
                    </div>

                    {/* Users Table */}
                    <div className="rounded-lg border border-gray-700 overflow-hidden">
                        <Table>
                            <TableHeader>
                                <TableRow className="border-gray-700 hover:bg-gray-800/50">
                                    <TableHead className="text-gray-300">Utilisateur</TableHead>
                                    <TableHead className="hidden md:table-cell text-gray-300">Contact</TableHead>
                                    <TableHead className="text-gray-300">Rôle</TableHead>
                                    <TableHead className="hidden sm:table-cell text-gray-300">Inscrit le</TableHead>
                                    <TableHead className="text-gray-300">Réservations</TableHead>
                                    <TableHead className="text-gray-300">Actions</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody aria-busy={isLoading}>
                                {isLoading ? (
                                    <TableRow>
                                        <TableCell colSpan={TABLE_COLUMNS} className="text-center text-gray-400 py-6" role="status">
                                            Chargement des utilisateurs...
                                        </TableCell>
                                    </TableRow>
                                ) : filteredUsers.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={TABLE_COLUMNS} className="text-center text-gray-400 py-6">
                                            {error
                                                ? "Liste indisponible."
                                                : users.length === 0
                                                  ? "Aucun utilisateur pour le moment."
                                                  : "Aucun utilisateur ne correspond à la recherche."}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    filteredUsers.map((user) => {
                                        const role = isAdminUser(user) ? ROLE_BADGES.admin : ROLE_BADGES.customer
                                        const name = fullName(user)
                                        return (
                                            <TableRow key={user.id} className="border-gray-700 hover:bg-gray-800/50">
                                                <TableCell>
                                                    <div>
                                                        <div className="font-medium text-white">{name}</div>
                                                        <div className="text-sm text-gray-400">ID : {user.id}</div>
                                                        {/* Sur petit écran : e-mail et date d'inscription sous le nom (colonnes masquées) */}
                                                        <div className="md:hidden text-sm text-gray-300 break-all">{user.email}</div>
                                                        <div className="sm:hidden text-xs text-gray-400">
                                                            {formatRegistrationDate(user.createdAt) ? (
                                                                <>
                                                                    Inscrit le <RegistrationDate createdAt={user.createdAt} />
                                                                </>
                                                            ) : (
                                                                "Date d'inscription inconnue"
                                                            )}
                                                        </div>
                                                    </div>
                                                </TableCell>
                                                <TableCell className="hidden md:table-cell">
                                                    <div className="space-y-1">
                                                        <div className="flex items-center text-gray-300">
                                                            <Mail className="mr-2 h-3 w-3" aria-hidden="true" />
                                                            <span className="text-sm">{user.email}</span>
                                                        </div>
                                                        <div className="flex items-center text-gray-300">
                                                            <Phone className="mr-2 h-3 w-3" aria-hidden="true" />
                                                            {user.cellPhone ? (
                                                                <span className="text-sm">{user.cellPhone}</span>
                                                            ) : (
                                                                <span className="text-sm text-gray-500">Non renseigné</span>
                                                            )}
                                                        </div>
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    <Badge className={role.className}>{role.label}</Badge>
                                                </TableCell>
                                                <TableCell className="hidden sm:table-cell text-gray-300">
                                                    <RegistrationDate createdAt={user.createdAt} />
                                                </TableCell>
                                                <TableCell>
                                                    <BookingCounts user={user} />
                                                </TableCell>
                                                <TableCell>
                                                    {/* Boutons pas encore branchés (aucune action côté front) */}
                                                    <div className="flex items-center space-x-2">
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            aria-label={`Modifier ${name}`}
                                                            className="border-gray-600 text-gray-300 hover:bg-gray-800 hover:text-yellow-400 bg-transparent"
                                                        >
                                                            <Edit className="h-3 w-3" aria-hidden="true" />
                                                        </Button>
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            aria-label={`Supprimer ${name}`}
                                                            className="border-red-600 text-red-400 hover:bg-red-900/50 hover:text-red-300 bg-transparent"
                                                        >
                                                            <Trash2 className="h-3 w-3" aria-hidden="true" />
                                                        </Button>
                                                    </div>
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
        </div>
    )
}
