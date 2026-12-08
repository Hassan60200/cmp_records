"use client"

import { useCallback, useEffect, useState } from "react"
import { apiFetch } from "@/lib/api"

/**
 * Réponse brute de GET /admin/users (AdminUserController, UserView) : comptes non supprimés, aucun autre champ
 * (pas de date d'inscription, de dernière connexion ni de nombre de réservations).
 * `roles` contient toujours "ROLE_USER" en plus des rôles stockés ("ROLE_CUSTOMER", "ROLE_ADMIN").
 */
export interface AdminUser {
    id: number
    email: string
    firstName: string
    lastName: string
    cellPhone: string // chaîne vide possible
    roles: string[]
}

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

    return { users, adminCount, customerCount: users.length - adminCount, isLoading, error, refresh }
}
