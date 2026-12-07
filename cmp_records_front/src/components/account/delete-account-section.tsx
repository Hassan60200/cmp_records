"use client"

import { useRef, useState } from "react"
import type { FormEvent } from "react"
import { AlertCircle, Loader2, ShieldAlert, Trash2 } from "lucide-react"
import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from "@/components/ui/alert-dialog"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { PasswordField } from "@/components/account/password-field"
import { countBookingsCancelledOnDeletion } from "@/hooks/useAccountSecurity"
import type { DeleteAccountResult } from "@/hooks/useAccountSecurity"
import { useUserBookings } from "@/hooks/useUserBookings"

interface DeleteAccountSectionProps {
    userId: number
    // Le back refuse (403) la suppression d'un compte administrateur depuis l'espace client
    isAdminAccount: boolean
    isDeleting: boolean
    onDelete: (password: string) => Promise<DeleteAccountResult>
}

/** Zone « Supprimer mon compte » (DELETE /api/me) : confirmation avec mot de passe dans un AlertDialog. */
export function DeleteAccountSection({ userId, isAdminAccount, isDeleting, onDelete }: DeleteAccountSectionProps) {
    const [open, setOpen] = useState(false)
    const [password, setPassword] = useState("")
    const [passwordError, setPasswordError] = useState<string | null>(null)
    const [error, setError] = useState<string | null>(null)
    const passwordRef = useRef<HTMLInputElement>(null)
    // Réservations chargées seulement à l'ouverture de la fenêtre (pas d'appel tant qu'elle reste fermée)
    const { bookings, isLoading: bookingsLoading, error: bookingsError } = useUserBookings(open ? userId : null)
    const toCancelCount = countBookingsCancelledOnDeletion(bookings)

    const handleOpenChange = (next: boolean) => {
        if (isDeleting) return
        setOpen(next)
        if (!next) {
            setPassword("")
            setPasswordError(null)
            setError(null)
        }
    }

    const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault()
        if (password === "" || isDeleting) return
        setPasswordError(null)
        setError(null)
        const result = await onDelete(password)
        if (result.ok) return // la page repart vers l'accueil
        if (result.field === "password") {
            setPasswordError(result.message)
            passwordRef.current?.focus()
        } else {
            setError(result.message)
        }
    }

    const bookingsSentence = (() => {
        if (bookingsLoading) return "Recherche de vos réservations à venir…"
        if (bookingsError) return "Toutes vos réservations à venir seront annulées."
        if (toCancelCount === 0) return "Vous n'avez aucune réservation à venir à annuler."
        return toCancelCount === 1
            ? "Votre réservation à venir sera annulée."
            : `Vos ${toCancelCount} réservations à venir seront annulées.`
    })()

    return (
        <Card className="border-red-900/60 bg-gray-900/50">
            <CardHeader>
                <div className="flex items-center gap-3">
                    <Trash2 className="h-5 w-5 text-red-400" aria-hidden="true" />
                    <CardTitle className="text-white">Supprimer mon compte</CardTitle>
                </div>
                <CardDescription className="text-gray-400">
                    Suppression définitive de votre compte et annulation de vos réservations à venir.
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-4 text-sm text-gray-300">
                {isAdminAccount ? (
                    <p className="flex items-start rounded-lg border border-gray-700 bg-gray-800/50 p-3" role="note">
                        <ShieldAlert className="mt-0.5 mr-2 h-4 w-4 shrink-0 text-yellow-400" aria-hidden="true" />
                        Un compte administrateur ne peut pas être supprimé depuis l&apos;espace client.
                    </p>
                ) : (
                    <Button type="button" variant="destructive" onClick={() => handleOpenChange(true)}>
                        <Trash2 className="h-4 w-4" aria-hidden="true" />
                        Supprimer mon compte…
                    </Button>
                )}
            </CardContent>

            <AlertDialog open={open} onOpenChange={handleOpenChange}>
                <AlertDialogContent
                    className="border-gray-700 bg-gray-900 text-white"
                    // Le focus va au champ mot de passe, première action attendue (sinon Radix le met sur « Annuler »)
                    onOpenAutoFocus={(e) => {
                        e.preventDefault()
                        passwordRef.current?.focus()
                    }}
                >
                    <form onSubmit={(e) => void handleSubmit(e)} noValidate className="grid gap-4">
                        <AlertDialogHeader>
                            <AlertDialogTitle>Supprimer définitivement votre compte ?</AlertDialogTitle>
                            <AlertDialogDescription className="text-gray-400">
                                Cette action est irréversible. <span aria-live="polite">{bookingsSentence}</span>
                            </AlertDialogDescription>
                        </AlertDialogHeader>

                        <ul className="list-disc space-y-1 pl-5 text-sm text-gray-300">
                            <li>
                                Toutes vos réservations à venir sont annulées, y compris celles à moins de 48 h, et vous
                                recevez un e-mail d&apos;annulation pour chacune.
                            </li>
                            <li>
                                Les messages envoyés via le formulaire de contact avec votre adresse e-mail sont
                                supprimés.
                            </li>
                            <li>
                                Votre compte est anonymisé : vos nom, prénom, e-mail et téléphone sont effacés ; vos
                                réservations passées sont conservées sans donnée personnelle pour l&apos;historique du
                                studio.
                            </li>
                            <li>Vous serez déconnecté. Votre adresse e-mail pourra servir à créer un nouveau compte.</li>
                        </ul>
                        <p className="text-sm text-gray-400">
                            Pensez à télécharger vos données avant de supprimer votre compte si vous souhaitez les
                            conserver.
                        </p>

                        <PasswordField
                            ref={passwordRef}
                            id="deleteAccountPassword"
                            label="Mot de passe, pour confirmer"
                            autoComplete="current-password"
                            value={password}
                            onChange={(value) => {
                                setPassword(value)
                                setPasswordError(null)
                            }}
                            error={passwordError ?? undefined}
                            disabled={isDeleting}
                        />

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
                                type="button"
                                disabled={isDeleting}
                                className="border-gray-600 bg-transparent text-gray-300 hover:bg-gray-800"
                            >
                                Annuler
                            </AlertDialogCancel>
                            <Button type="submit" variant="destructive" disabled={password === "" || isDeleting}>
                                {isDeleting ? (
                                    <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />
                                ) : (
                                    <Trash2 className="h-4 w-4" aria-hidden="true" />
                                )}
                                {isDeleting ? "Suppression…" : "Supprimer définitivement"}
                            </Button>
                        </AlertDialogFooter>
                    </form>
                </AlertDialogContent>
            </AlertDialog>
        </Card>
    )
}
