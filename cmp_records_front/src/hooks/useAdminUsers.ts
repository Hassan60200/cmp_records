"use client"

import { useCallback, useEffect, useState } from "react"
import { apiFetch } from "@/lib/api"
import { studioNow } from "@/lib/studio-availability"

/**
 * Réponse brute de GET /admin/users (AdminUserController, UserView) : comptes non supprimés
 * (pas de dernière connexion).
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
}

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
    }
}
