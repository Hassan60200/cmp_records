"use client"

import { useCallback, useEffect, useState } from "react"
import { apiFetch, readApiError } from "@/lib/api"
import { studioNow } from "@/lib/studio-availability"

/** Origine du compte : inscription sur le site ou création par le studio (POST /admin/users). */
export type AdminUserOrigin = "website" | "admin"

/**
 * Réponse brute de GET /admin/users (AdminUserController, AdminUserView) : comptes non supprimés
 * (pas de dernière connexion). Même forme dans les réponses de POST /admin/users et de
 * POST /admin/users/{id}/resend-invitation.
 * `roles` contient toujours "ROLE_USER" en plus des rôles stockés ("ROLE_CUSTOMER", "ROLE_ADMIN").
 */
export interface AdminUser {
    id: number
    email: string
    firstName: string
    lastName: string
    cellPhone: string // chaîne vide possible
    roles: string[]
    /** Date d'inscription `Y-m-d H:i:s`, heure murale de Paris sans fuseau ; null pour les comptes antérieurs (date inconnue). */
    createdAt: string | null
    /** Réservations non annulées (confirmées et en attente, passées et à venir). */
    bookingsCount: number
    /** Réservations annulées. */
    cancelledBookingsCount: number
    origin: AdminUserOrigin
    /** Mot de passe pas encore défini (compte créé par le studio) : invitation en attente. */
    invitationPending: boolean
    /** Échéance du lien en cours `Y-m-d H:i:s` (heure murale de Paris) ; null sans lien en cours. */
    invitationExpiresAt: string | null
    /** Échéance passée : l'invitation est à renvoyer. */
    invitationExpired: boolean
}

/** Corps de POST /admin/users (téléphone normalisé par le back : 10 chiffres commençant par 0, +33 accepté). */
export interface NewCustomer {
    firstName: string
    lastName: string
    email: string
    phone: string
}

export type CreateCustomerResult =
    | { ok: true; user: AdminUser; message: string; invitationSent: boolean }
    /** `existingUserId` : 409, un compte utilise déjà cette adresse (comparaison sans casse). */
    | { ok: false; message: string; existingUserId?: number }

export type InvitationActionResult = { ok: true; user: AdminUser; message: string } | { ok: false; message: string }

type CreateCustomerResponse = AdminUser & { message: string; invitationSent: boolean }
type ResendInvitationResponse = AdminUser & { message: string }

/**
 * Date d'inscription au format fr-FR (01/03/2026), lue telle quelle sur la chaîne murale de Paris
 * (jamais convertie dans le fuseau du navigateur) ; null si la date est inconnue.
 */
export function formatRegistrationDate(createdAt: string | null): string | null {
    const match = createdAt?.match(/^(\d{4})-(\d{2})-(\d{2})/)
    return match ? `${match[3]}/${match[2]}/${match[1]}` : null
}

/** Comptes inscrits pendant le mois civil `YYYY-MM` (heure de Paris) ; les dates inconnues ne comptent pas. */
export const countRegisteredInMonth = (users: AdminUser[], month: string): number =>
    users.filter((user) => user.createdAt?.slice(0, 7) === month).length

export const isAdminUser = (user: AdminUser): boolean => user.roles.includes("ROLE_ADMIN")

/** Échéance d'invitation au format fr-FR (« 16/12/2026 à 14:05 »), lue telle quelle (heure murale de Paris). */
export function formatInvitationDeadline(expiresAt: string | null): string | null {
    const match = expiresAt?.match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/)
    return match ? `${match[3]}/${match[2]}/${match[1]} à ${match[4]}:${match[5]}` : null
}

// Messages de validation du back encore en anglais (value objects partagés avec l'inscription) : traduits pour l'admin
const FIELD_LABELS: Record<string, string> = {
    firstName: "Le prénom",
    lastName: "Le nom",
    email: "L'adresse e-mail",
    phone: "Le téléphone",
}

function translateValidationMessage(message: string): string {
    if (message === "This value is not a valid email address.") return "L'adresse e-mail n'est pas valide."
    const blank = message.match(/^"(\w+)" (?:must not be blank|is required and must be a string)\.$/)
    if (blank && FIELD_LABELS[blank[1]]) return `${FIELD_LABELS[blank[1]]} est obligatoire.`
    const tooLong = message.match(/^"(\w+)" must be at most (\d+) characters\.$/)
    if (tooLong && FIELD_LABELS[tooLong[1]]) return `${FIELD_LABELS[tooLong[1]]} ne peut pas dépasser ${tooLong[2]} caractères.`
    return message
}

/** Message lisible d'une réponse en erreur des routes d'écriture admin users (hors 409 de la création). */
async function writeErrorMessage(res: Response, fallback: string): Promise<string> {
    if (res.status === 401) return "Votre session a expiré, veuillez vous reconnecter."
    if (res.status === 403) return readApiError(res, "Accès réservé aux administrateurs.")
    if (res.status === 404) return "Ce compte n'existe plus : rechargez la liste."
    if (res.status === 400) return translateValidationMessage(await readApiError(res, fallback))
    // 409 (invitation plus en attente), 429 (trop de tentatives), 503 (e-mail non parti) : message du back
    if (res.status === 409 || res.status === 429 || res.status === 503) return readApiError(res, fallback)
    return fallback
}

const NETWORK_ERROR = "Impossible de joindre le serveur. Vérifiez votre connexion puis réessayez."

/** Compte remplacé (ou ajouté en fin de liste, ordre du back : tri par id). */
const upsertUser = (users: AdminUser[], user: AdminUser): AdminUser[] =>
    users.some((u) => u.id === user.id) ? users.map((u) => (u.id === user.id ? user : u)) : [...users, user]

const errorMessageFor = (status: number): string => {
    if (status === 401) return "Votre session a expiré, veuillez vous reconnecter."
    if (status === 403) return "Accès réservé aux administrateurs."
    return "Impossible de charger les utilisateurs."
}

/** Liste des comptes (admin), dans l'ordre renvoyé par le back. */
export function useAdminUsers() {
    const [users, setUsers] = useState<AdminUser[]>([])
    const [isLoading, setIsLoading] = useState(true)
    const [error, setError] = useState<string | null>(null)
    const [reloadKey, setReloadKey] = useState(0)

    useEffect(() => {
        const controller = new AbortController()

        const load = async () => {
            try {
                const res = await apiFetch("/admin/users", { signal: controller.signal })
                if (controller.signal.aborted) return
                if (!res.ok) {
                    setError(errorMessageFor(res.status))
                    return
                }
                const data = (await res.json()) as AdminUser[]
                if (controller.signal.aborted) return
                setUsers(data)
                setError(null)
            } catch (err) {
                if (controller.signal.aborted) return
                console.error("Erreur lors du chargement des utilisateurs :", err)
                setError("Impossible de charger les utilisateurs.")
            } finally {
                if (!controller.signal.aborted) setIsLoading(false)
            }
        }

        void load()
        return () => controller.abort()
    }, [reloadKey])

    /** Recharge la liste (bouton « Réessayer »). */
    const refresh = useCallback(() => {
        setIsLoading(true)
        setError(null)
        setReloadKey((key) => key + 1)
    }, [])

    /** Recharge la liste sans écran de chargement (la liste actuelle reste affichée en attendant). */
    const reloadSilently = useCallback(() => setReloadKey((key) => key + 1), [])

    /**
     * POST /admin/users : compte client créé par le studio (ROLE_CUSTOMER, mot de passe défini par le client avec
     * le lien d'invitation). Le compte renvoyé est ajouté tout de suite, puis la liste est relue.
     */
    const createCustomer = useCallback(
        async (input: NewCustomer): Promise<CreateCustomerResult> => {
            try {
                const res = await apiFetch("/admin/users", { method: "POST", body: JSON.stringify(input) })
                if (res.status === 409) {
                    let existingUserId: number | undefined
                    try {
                        const data = (await res.json()) as { existingUserId?: unknown }
                        if (typeof data.existingUserId === "number") existingUserId = data.existingUserId
                    } catch {
                        // Corps illisible : message générique sans lien vers le compte
                    }
                    return { ok: false, message: "Un compte existe déjà avec cette adresse e-mail.", existingUserId }
                }
                if (!res.ok) return { ok: false, message: await writeErrorMessage(res, "Impossible de créer le compte client.") }
                const { message, invitationSent, ...user } = (await res.json()) as CreateCustomerResponse
                setUsers((list) => upsertUser(list, user))
                reloadSilently()
                return { ok: true, user, message, invitationSent }
            } catch (err) {
                console.error("Erreur lors de la création du compte client :", err)
                return { ok: false, message: NETWORK_ERROR }
            }
        },
        [reloadSilently],
    )

    /** POST /admin/users/{id}/resend-invitation : nouveau lien (l'ancien est invalidé), avant comme après l'échéance. */
    const resendInvitation = useCallback(
        async (id: number): Promise<InvitationActionResult> => {
            try {
                const res = await apiFetch(`/admin/users/${id}/resend-invitation`, { method: "POST" })
                if (!res.ok) {
                    // 409 : mot de passe défini entre-temps ; 404 : compte supprimé ; 503 : nouvelle échéance enregistrée
                    // malgré l'échec de l'e-mail → liste relue
                    if (res.status === 409 || res.status === 404 || res.status === 503) reloadSilently()
                    const message = await writeErrorMessage(res, "Impossible de renvoyer l'invitation.")
                    if (res.status === 503) return { ok: false, message: `${message} Le lien précédent n'est plus valable.` }
                    if (res.status === 409) return { ok: false, message: `${message} Le client peut déjà se connecter.` }
                    return { ok: false, message }
                }
                const { message, ...user } = (await res.json()) as ResendInvitationResponse
                setUsers((list) => upsertUser(list, user))
                return { ok: true, user, message }
            } catch (err) {
                console.error("Erreur lors du renvoi de l'invitation :", err)
                return { ok: false, message: NETWORK_ERROR }
            }
        },
        [reloadSilently],
    )

    const adminCount = users.filter(isAdminUser).length
    // Mois courant à Paris (studioNow), comparé à la chaîne murale du back sans passer par le fuseau du navigateur
    const newThisMonthCount = countRegisteredInMonth(users, studioNow().date.slice(0, 7))
    const unknownDateCount = users.filter((user) => user.createdAt === null).length

    return {
        users,
        adminCount,
        customerCount: users.length - adminCount,
        newThisMonthCount,
        unknownDateCount,
        isLoading,
        error,
        refresh,
        reloadSilently,
        createCustomer,
        resendInvitation,
    }
}
