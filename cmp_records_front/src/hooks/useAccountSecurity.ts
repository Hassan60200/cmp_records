"use client"

import { useCallback, useState } from "react"
import { apiFetch, readApiError } from "@/lib/api"
import { downloadBlob } from "@/lib/download"
import { fromMinutes, studioNow } from "@/lib/studio-availability"
import { useAuth } from "@/hooks/useAuth"

// Droits du client sur son compte (AccountController du back, utilisateur de la session uniquement) :
// PATCH /api/me/password, GET /api/me/export, DELETE /api/me. Erreurs du back : {"message": "..."}.

export interface ChangePasswordInput {
    currentPassword: string
    newPassword: string
    // Vérifiée ici seulement, jamais envoyée au back
    confirmPassword: string
}

export type ChangePasswordField = keyof ChangePasswordInput

export type ChangePasswordResult =
    | { ok: true; message: string }
    | { ok: false; message: string; field?: ChangePasswordField }

export type ExportResult = { ok: true; fileName: string } | { ok: false; message: string }

export type DeleteAccountResult = { ok: true } | { ok: false; message: string; field?: "password" }

// Messages 400 du back (UserExceptionSubscriber) rattachés à un champ du formulaire
const CURRENT_PASSWORD_INCORRECT = "Le mot de passe actuel est incorrect."
const PASSWORD_UNCHANGED = "Le nouveau mot de passe doit être différent du mot de passe actuel."
// Message anglais de PasswordPolicy (hérité de l'inscription), traduit ici
const NEW_PASSWORD_BLANK = '"newPassword" must not be blank.'
const NEW_PASSWORD_REQUIRED = "Saisissez un nouveau mot de passe."

const NETWORK_ERROR = "Impossible de joindre le serveur. Vérifiez votre connexion et réessayez."

/** Validation locale : mêmes règles que le back (non vide, différent de l'actuel) plus la confirmation. */
export function validateChangePassword(input: ChangePasswordInput): Partial<Record<ChangePasswordField, string>> {
    const errors: Partial<Record<ChangePasswordField, string>> = {}
    if (input.currentPassword === "") errors.currentPassword = "Saisissez votre mot de passe actuel."
    if (input.newPassword === "") {
        errors.newPassword = NEW_PASSWORD_REQUIRED
    } else if (input.currentPassword !== "" && input.newPassword === input.currentPassword) {
        errors.newPassword = PASSWORD_UNCHANGED
    }
    if (input.confirmPassword === "") {
        errors.confirmPassword = "Confirmez le nouveau mot de passe."
    } else if (input.newPassword !== "" && input.confirmPassword !== input.newPassword) {
        errors.confirmPassword = "La confirmation ne correspond pas au nouveau mot de passe."
    }
    return errors
}

/**
 * Nom du fichier d'export. Le back l'envoie dans Content-Disposition, mais cet en-tête n'est lisible en JavaScript
 * cross-origin que s'il figure dans Access-Control-Expose-Headers (ce n'est pas le cas aujourd'hui dans
 * nelmio_cors.yaml) : on retombe alors sur le même nom, recalculé avec la date du jour à Paris.
 */
function exportFileName(response: Response): string {
    const header = response.headers.get("Content-Disposition")
    const match = header?.match(/filename="?([A-Za-z0-9._-]+\.json)"?/)
    return match?.[1] ?? `cmp-records-mes-donnees-${studioNow().date}.json`
}

export function useAccountSecurity() {
    const { endSessionAfterAccountDeletion } = useAuth()
    const [isChangingPassword, setIsChangingPassword] = useState(false)
    const [isExporting, setIsExporting] = useState(false)
    const [isDeleting, setIsDeleting] = useState(false)

    const changePassword = useCallback(async (input: ChangePasswordInput): Promise<ChangePasswordResult> => {
        setIsChangingPassword(true)
        try {
            const res = await apiFetch("/api/me/password", {
                method: "PATCH",
                body: JSON.stringify({ currentPassword: input.currentPassword, newPassword: input.newPassword }),
            })
            if (res.ok) {
                return { ok: true, message: await readApiError(res, "Votre mot de passe a été modifié.") }
            }
            if (res.status === 400) {
                const message = await readApiError(res, "Le changement de mot de passe a été refusé.")
                if (message === CURRENT_PASSWORD_INCORRECT) return { ok: false, message, field: "currentPassword" }
                if (message === PASSWORD_UNCHANGED) return { ok: false, message, field: "newPassword" }
                if (message === NEW_PASSWORD_BLANK) return { ok: false, message: NEW_PASSWORD_REQUIRED, field: "newPassword" }
                return { ok: false, message }
            }
            if (res.status === 429) {
                return { ok: false, message: await readApiError(res, "Trop de tentatives. Réessayez plus tard.") }
            }
            // 401 : apiFetch déconnecte et redirige vers /login ; 403 : origine refusée
            return {
                ok: false,
                message: await readApiError(res, "Le changement de mot de passe a échoué. Réessayez plus tard."),
            }
        } catch (err) {
            console.error("Erreur lors du changement de mot de passe :", err)
            return { ok: false, message: NETWORK_ERROR }
        } finally {
            setIsChangingPassword(false)
        }
    }, [])

    const exportPersonalData = useCallback(async (): Promise<ExportResult> => {
        setIsExporting(true)
        try {
            const res = await apiFetch("/api/me/export")
            if (!res.ok) {
                return {
                    ok: false,
                    message: await readApiError(res, "Impossible de récupérer vos données. Réessayez plus tard."),
                }
            }
            const fileName = exportFileName(res)
            downloadBlob(await res.blob(), fileName)
            return { ok: true, fileName }
        } catch (err) {
            console.error("Erreur lors de l'export des données :", err)
            return { ok: false, message: NETWORK_ERROR }
        } finally {
            setIsExporting(false)
        }
    }, [])

    /**
     * DELETE /api/me. Sur 204, la session est terminée (cookie déjà expiré par le back) et la page repart vers
     * l'accueil : `isDeleting` reste vrai jusqu'au rechargement pour que rien ne soit recliquable.
     */
    const deleteAccount = useCallback(
        async (password: string): Promise<DeleteAccountResult> => {
            setIsDeleting(true)
            try {
                const res = await apiFetch("/api/me", { method: "DELETE", body: JSON.stringify({ password }) })
                if (res.status === 204) {
                    endSessionAfterAccountDeletion()
                    return { ok: true }
                }
                setIsDeleting(false)
                if (res.status === 400) {
                    const message = await readApiError(res, "La suppression du compte a été refusée.")
                    // Même exception que pour le changement de mot de passe : formulation adaptée à ce formulaire
                    if (message === CURRENT_PASSWORD_INCORRECT) {
                        return { ok: false, message: "Mot de passe incorrect.", field: "password" }
                    }
                    return { ok: false, message, field: "password" }
                }
                if (res.status === 429) {
                    return { ok: false, message: await readApiError(res, "Trop de tentatives. Réessayez plus tard.") }
                }
                // 403 : compte administrateur (ou origine refusée), message du back affiché tel quel
                return {
                    ok: false,
                    message: await readApiError(res, "La suppression du compte a échoué. Réessayez plus tard."),
                }
            } catch (err) {
                console.error("Erreur lors de la suppression du compte :", err)
                setIsDeleting(false)
                return { ok: false, message: NETWORK_ERROR }
            }
        },
        [endSessionAfterAccountDeletion],
    )

    return { changePassword, isChangingPassword, exportPersonalData, isExporting, deleteAccount, isDeleting }
}

/**
 * Réservations que la suppression du compte annulera : non annulées et dont la séance n'a pas commencé, comparé en
 * heure murale de Paris comme le back (StudioClock), sur les chaînes brutes "YYYY-MM-DD HH:mm:ss" de l'API.
 * Une séance en cours n'est pas comptée (le back ne l'annule pas).
 */
export function countBookingsCancelledOnDeletion(
    bookings: ReadonlyArray<{ status: string; startAtWallClock: string }>,
    now: Date = new Date(),
): number {
    const { date, minutes } = studioNow(now)
    const nowWallClock = `${date} ${fromMinutes(minutes)}`
    return bookings.filter((b) => b.status !== "cancelled" && b.startAtWallClock.slice(0, 16) > nowWallClock).length
}
