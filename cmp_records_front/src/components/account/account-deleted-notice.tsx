"use client"

import { useEffect, useState } from "react"
import { CheckCircle, X } from "lucide-react"
import { consumeAccountDeletedNotice } from "@/lib/account-deleted-notice"

/**
 * Confirmation affichée sur l'accueil après la suppression du compte (signal posé en sessionStorage juste avant le
 * rechargement, effacé dès sa lecture : un nouveau rechargement ne la réaffiche pas). La zone `role="status"` est
 * présente dès le rendu, vide, pour que le message ajouté ensuite soit annoncé par les lecteurs d'écran.
 */
export function AccountDeletedNotice() {
    const [visible, setVisible] = useState(false)

    useEffect(() => {
        // sessionStorage n'existe que dans le navigateur : lu après l'hydratation
        if (consumeAccountDeletedNotice()) setVisible(true)
    }, [])

    return (
        <div role="status" className="container mx-auto px-4">
            {visible && (
                <div className="mt-6 flex items-start gap-3 rounded-lg border border-green-700 bg-green-900/50 p-4 text-green-100">
                    <CheckCircle className="mt-0.5 h-5 w-5 shrink-0" aria-hidden="true" />
                    <p className="flex-1">
                        Votre compte a été supprimé et vous avez été déconnecté. Vos éventuelles réservations à venir ont été
                        annulées, avec un e-mail d&apos;annulation pour chacune.
                    </p>
                    <button
                        type="button"
                        onClick={() => setVisible(false)}
                        aria-label="Fermer le message"
                        className="rounded text-green-200 outline-none hover:text-white focus-visible:ring-2 focus-visible:ring-yellow-400"
                    >
                        <X className="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>
            )}
        </div>
    )
}
