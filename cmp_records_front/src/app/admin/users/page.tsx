"use client"

import { useEffect, useRef, useState } from "react"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Badge } from "@/components/ui/badge"
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table"
import { AlertCircle, AlertTriangle, CheckCircle2, Search, Edit, Trash2, Mail, Phone, Loader2, Send, UserPlus } from "lucide-react"
import { CustomerFormDialog } from "@/components/admin/customer-form-dialog"
import type { CreatedCustomer } from "@/components/admin/customer-form-dialog"
import { formatInvitationDeadline, formatRegistrationDate, isAdminUser, useAdminUsers } from "@/hooks/useAdminUsers"
import type { AdminUser } from "@/hooks/useAdminUsers"
import { cn } from "@/lib/utils"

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

/** Invitation d'un compte créé par le studio : badge « en attente » ou « expirée » et échéance du lien. */
function InvitationStatus({ user }: { user: AdminUser }) {
    if (!user.invitationPending) return null
    const deadline = formatInvitationDeadline(user.invitationExpiresAt)
    return (
        <div className="mt-1 space-y-1">
            {user.invitationExpired ? (
                <Badge className="bg-red-900/50 text-red-300 border-red-700">Invitation expirée</Badge>
            ) : (
                <Badge className="bg-amber-900/50 text-amber-300 border-amber-700">Invitation en attente</Badge>
            )}
            <div className="text-xs text-gray-400">
                {deadline
                    ? `${user.invitationExpired ? "Lien expiré le" : "Lien valable jusqu'au"} ${deadline}`
                    : "Mot de passe non défini, aucun lien en cours"}
            </div>
        </div>
    )
}

type ResendState = { status: "loading" } | { status: "done"; ok: boolean; message: string }

/**
 * « Renvoyer l'invitation » (comptes sans mot de passe) : nouveau lien, l'ancien n'est plus valable. État tenu par la
 * page : le message reste affiché si la ligne n'est plus en attente après rechargement (409 : mot de passe défini).
 */
function ResendInvitation({
    user,
    name,
    state,
    onResend,
}: {
    user: AdminUser
    name: string
    state: ResendState | undefined
    onResend: (id: number) => void
}) {
    const isLoading = state?.status === "loading"
    return (
        <div className="mb-2 space-y-1">
            {user.invitationPending && (
                <Button
                    size="sm"
                    variant="outline"
                    onClick={() => onResend(user.id)}
                    disabled={isLoading}
                    aria-label={`Renvoyer l'invitation à ${name}`}
                    className="border-amber-600 bg-transparent text-amber-300 hover:bg-amber-900/40 hover:text-amber-200"
                >
                    {isLoading ? (
                        <Loader2 className="h-3 w-3 animate-spin" aria-hidden="true" />
                    ) : (
                        <Send className="h-3 w-3" aria-hidden="true" />
                    )}
                    {isLoading ? "Envoi…" : "Renvoyer l'invitation"}
                </Button>
            )}
            {state?.status === "done" && (
                <p role={state.ok ? "status" : "alert"} className={cn("max-w-56 text-xs", state.ok ? "text-green-300" : "text-red-300")}>
                    {state.message}
                </p>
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
    const {
        users,
        adminCount,
        customerCount,
        newThisMonthCount,
        unknownDateCount,
        isLoading,
        error,
        refresh,
        reloadSilently,
        createCustomer,
        resendInvitation,
    } = useAdminUsers()
    const [isFormOpen, setIsFormOpen] = useState(false)
    const [notice, setNotice] = useState<{ ok: boolean; message: string } | null>(null)
    // Ligne mise en évidence (compte créé, ou compte existant signalé par un 409) ; défilement fait une seule fois
    const [highlightedId, setHighlightedId] = useState<number | null>(null)
    const pendingScrollId = useRef<number | null>(null)

    useEffect(() => {
        const id = pendingScrollId.current
        if (id === null) return
        const row = document.getElementById(`user-row-${id}`)
        if (!row) return // pas encore dans la liste (rechargement en cours) : nouvel essai au prochain rendu
        pendingScrollId.current = null
        row.scrollIntoView({ behavior: "smooth", block: "center" })
        row.focus({ preventScroll: true })
    })

    /** Met la ligne en évidence (recherche vidée pour qu'elle soit affichée), puis y fait défiler et y place le focus. */
    const highlightUser = (id: number) => {
        setSearchTerm("")
        setHighlightedId(id)
        pendingScrollId.current = id
        // Compte absent de la liste chargée (créé depuis un autre poste) : liste relue
        if (!users.some((user) => user.id === id)) reloadSilently()
    }

    const [resendStates, setResendStates] = useState<Record<number, ResendState>>({})
    const handleResend = async (id: number) => {
        setResendStates((states) => ({ ...states, [id]: { status: "loading" } }))
        const result = await resendInvitation(id)
        setResendStates((states) => ({ ...states, [id]: { status: "done", ok: result.ok, message: result.message } }))
    }

    const handleCreated = (result: CreatedCustomer) => {
        setIsFormOpen(false)
        setNotice({
            ok: result.invitationSent,
            message: result.invitationSent
                ? `${result.message} (${result.user.email})`
                : `${result.message} Utilisez « Renvoyer l'invitation » sur la ligne du compte.`,
        })
        highlightUser(result.user.id)
    }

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
            <div className="flex flex-wrap items-center justify-between gap-4 mt-5">
                <p className="text-gray-400">Gérez les comptes utilisateurs de votre plateforme</p>
                <Button
                    onClick={() => {
                        setNotice(null)
                        setIsFormOpen(true)
                    }}
                    className="bg-yellow-400 text-black hover:bg-yellow-500"
                >
                    <UserPlus className="h-4 w-4" aria-hidden="true" />
                    Nouveau client
                </Button>
            </div>

            <CustomerFormDialog
                open={isFormOpen}
                onOpenChange={setIsFormOpen}
                onCreate={createCustomer}
                onCreated={handleCreated}
                existingAccountAction={{
                    label: "Ouvrir le compte existant",
                    onSelect: (id) => {
                        setIsFormOpen(false)
                        highlightUser(id)
                    },
                }}
            />

            {/* Résultat de la création : zone toujours présente pour être annoncée */}
            <div role="status" aria-live="polite">
                {notice && (
                    <div
                        className={cn(
                            "p-4 rounded-lg border flex flex-wrap items-start gap-3",
                            notice.ok
                                ? "bg-green-900/40 border-green-700 text-green-200"
                                : "bg-amber-900/40 border-amber-700 text-amber-200",
                        )}
                    >
                        {notice.ok ? (
                            <CheckCircle2 className="mt-0.5 h-5 w-5 shrink-0" aria-hidden="true" />
                        ) : (
                            <AlertTriangle className="mt-0.5 h-5 w-5 shrink-0" aria-hidden="true" />
                        )}
                        <span className="flex-1">{notice.message}</span>
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => setNotice(null)}
                            className="text-current hover:bg-white/10"
                        >
                            Fermer
                        </Button>
                    </div>
                )}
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
                                        const highlighted = user.id === highlightedId
                                        return (
                                            <TableRow
                                                key={user.id}
                                                id={`user-row-${user.id}`}
                                                tabIndex={highlighted ? -1 : undefined}
                                                aria-current={highlighted ? "true" : undefined}
                                                className={cn(
                                                    "border-gray-700 hover:bg-gray-800/50 scroll-mt-24 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-yellow-400",
                                                    highlighted && "bg-yellow-400/10 outline-2 -outline-offset-2 outline-yellow-400",
                                                )}
                                            >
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
                                                    <InvitationStatus user={user} />
                                                </TableCell>
                                                <TableCell className="hidden sm:table-cell text-gray-300">
                                                    <RegistrationDate createdAt={user.createdAt} />
                                                </TableCell>
                                                <TableCell>
                                                    <BookingCounts user={user} />
                                                </TableCell>
                                                <TableCell>
                                                    {(user.invitationPending || resendStates[user.id]) && (
                                                        <ResendInvitation
                                                            user={user}
                                                            name={name}
                                                            state={resendStates[user.id]}
                                                            onResend={(id) => void handleResend(id)}
                                                        />
                                                    )}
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
