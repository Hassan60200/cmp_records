"use client"

import { apiFetch, setUnauthorizedHandler } from "@/lib/api"
import { rememberAccountDeleted } from "@/lib/account-deleted-notice"
import { createContext, useContext, useState, useEffect, useCallback } from "react"
import type { ReactNode } from "react"
import { useRouter } from "next/navigation"

// Interface qui correspond exactement à l'entité User Symfony avec les groupes user:read
export interface User {
    id: number
    lastName: string | null
    firstName: string | null
    email: string
    cellPhone: string | null
    roles: string[]
    bookings?: []
}

// Champs modifiables du profil (PATCH /api/user/{id})
export interface ProfileUpdate {
    firstName: string
    lastName: string
    cellPhone: string
}

// errors : un message par champ, renvoyé par le back en cas de 400 (clés = noms des champs de l'API)
export type UpdateProfileResult =
    | { ok: true }
    | { ok: false; message: string; errors: Partial<Record<keyof ProfileUpdate, string>> }

interface AuthState {
    isAuthenticated: boolean
    user: User | null
    isLoading: boolean
}

// Seule donnée d'auth gardée dans le navigateur : l'id de l'utilisateur (pas un secret), pour retrouver son
// profil au rechargement. Le JWT est dans le cookie HttpOnly BEARER, illisible en JavaScript.
const USER_ID_KEY = "userId"
// Clés des versions précédentes (JWT et e-mail en localStorage), supprimées au chargement. "pendingDepositPayments" :
// palliatif temporaire de la branche de l'acompte (URL Stripe des paiements en attente), remplacé par `payment` des
// réservations ; nettoyage des navigateurs qui l'ont encore, à retirer quand plus aucun ne peut l'avoir.
const LEGACY_KEYS = ["jwt", "token", "email", "pendingDepositPayments"]

const LOGGED_OUT: AuthState = { isAuthenticated: false, user: null, isLoading: false }

const readStoredUserId = (): number | null => {
    const raw = window.localStorage.getItem(USER_ID_KEY)
    const id = raw ? Number.parseInt(raw, 10) : Number.NaN
    return Number.isInteger(id) && id > 0 ? id : null
}

// L'état d'authentification est créé UNE fois par AuthProvider (dans app/layout.tsx) et partagé :
// GET /api/users/{id} est appelé une seule fois au chargement, pas à chaque composant.
// Connecté = cette route répond 200 avec le cookie ; l'expiration du JWT n'est connue que par un 401.
function useAuthState() {
    const router = useRouter()
    const [authState, setAuthState] = useState<AuthState>({
        isAuthenticated: false,
        user: null,
        isLoading: true,
    })

    const clearAuth = useCallback(() => {
        window.localStorage.removeItem(USER_ID_KEY)
        setAuthState(LOGGED_OUT)
    }, [])

    // 401 sur une route protégée (apiFetch) : session expirée, retour à la page de connexion
    useEffect(() => {
        setUnauthorizedHandler(() => {
            clearAuth()
            if (window.location.pathname !== "/login") router.replace("/login")
        })
        return () => setUnauthorizedHandler(null)
    }, [clearAuth, router])

    // `auth: false` : vérification de session, un 401 veut juste dire « déconnecté » (pas de redirection)
    const fetchUserInfo = async (
        userId: number,
        auth: boolean,
    ): Promise<{ user: User } | { user: null; unauthorized: boolean }> => {
        try {
            const response = await apiFetch(`/api/users/${userId}`, { auth })
            if (response.ok) {
                const userData: User = await response.json()
                return { user: userData }
            }
            // 401 : pas de cookie ou JWT expiré ; 403 / 404 : l'id stocké n'est pas (ou plus) celui de la session
            const unauthorized = [401, 403, 404].includes(response.status)
            if (!unauthorized) console.error("Erreur lors de la récupération des informations utilisateur")
            return { user: null, unauthorized }
        } catch (error) {
            console.error("Erreur réseau:", error)
            return { user: null, unauthorized: false }
        }
    }

    const checkAuthStatus = async () => {
        const userId = readStoredUserId()
        if (!userId) {
            clearAuth()
            return
        }

        const result = await fetchUserInfo(userId, false)
        if (result.user) {
            setAuthState({ isAuthenticated: true, user: result.user, isLoading: false })
        } else if (result.unauthorized) {
            clearAuth()
        } else {
            // Erreur réseau ou serveur : affiché comme déconnecté, mais l'id est gardé pour réessayer au rechargement
            setAuthState(LOGGED_OUT)
        }
    }

    useEffect(() => {
        LEGACY_KEYS.forEach((key) => window.localStorage.removeItem(key))
        checkAuthStatus()
        // Une seule vérification au montage du provider
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [])

    // Déconnexion : seul le back peut supprimer le cookie HttpOnly (POST /api/logout). L'état local est vidé
    // même si l'appel échoue (réseau coupé) : le cookie expirera de lui-même.
    const logout = async (): Promise<void> => {
        try {
            const response = await apiFetch("/api/logout", { method: "POST", auth: false })
            if (!response.ok) console.error(`Déconnexion : réponse ${response.status} de l'API`)
        } catch (error) {
            console.error("Erreur réseau lors de la déconnexion:", error)
        }
        clearAuth()
        // Rediriger vers la page d'accueil
        window.location.href = "/"
    }

    /**
     * Fin de session après suppression du compte (DELETE /api/me → 204) : le back a déjà expiré le cookie BEARER,
     * POST /api/logout serait inutile. Même nettoyage que `logout` (userId effacé, rechargement complet vers
     * l'accueil, qui repart d'un état déconnecté), avec deux différences voulues :
     * - le gestionnaire de 401 est retiré d'abord : une requête encore en vol qui reviendrait en 401 ne doit pas
     *   rediriger vers /login pendant la transition ;
     * - l'état React n'est pas remis à « déconnecté » avant de partir : AccountShell redirigerait alors vers /login
     *   en concurrence avec le rechargement. Cet état disparaît avec le rechargement.
     */
    const endSessionAfterAccountDeletion = (): void => {
        setUnauthorizedHandler(null)
        window.localStorage.removeItem(USER_ID_KEY)
        rememberAccountDeleted()
        // replace : le retour arrière ne ramène pas sur la page de sécurité d'un compte qui n'existe plus
        window.location.replace("/")
    }

    // Appelé après POST /api/login réussi (cookie déjà posé par le back) avec l'utilisateur de la réponse
    const login = async (user: User): Promise<void> => {
        window.localStorage.setItem(USER_ID_KEY, user.id.toString())

        return new Promise((resolve) => {
            setAuthState({
                isAuthenticated: true,
                user,
                isLoading: false,
            })
            // Laisse le temps à React de rerender
            setTimeout(resolve, 10)
        })
    }

    const updateUserInfo = async () => {
        if (authState.user && authState.user.id > 0) {
            const result = await fetchUserInfo(authState.user.id, true)
            if (result.user) {
                const userInfo = result.user
                setAuthState((prev) => ({
                    ...prev,
                    user: userInfo,
                }))
            }
        }
    }

    const updateProfile = async (data: ProfileUpdate): Promise<UpdateProfileResult> => {
        const currentUser = authState.user
        if (!currentUser || currentUser.id <= 0) {
            return { ok: false, message: "Vous devez être connecté pour modifier votre profil.", errors: {} }
        }

        try {
            const response = await apiFetch(`/api/user/${currentUser.id}`, {
                method: "PATCH",
                body: JSON.stringify({
                    firstName: data.firstName.trim(),
                    lastName: data.lastName.trim(),
                    cellPhone: data.cellPhone.trim(),
                }),
            })

            if (response.ok) {
                // Recharge le profil depuis l'API : le back normalise le téléphone et trime les noms
                await updateUserInfo()
                return { ok: true }
            }

            const body: { message?: string; errors?: Partial<Record<keyof ProfileUpdate, string>> } =
                await response.json().catch(() => ({}))

            if (response.status === 401) {
                return { ok: false, message: "Votre session a expiré, veuillez vous reconnecter.", errors: {} }
            }
            if (response.status === 403) {
                return { ok: false, message: "Vous ne pouvez modifier que votre propre profil.", errors: {} }
            }
            return {
                ok: false,
                message: body.message || "La mise à jour du profil a échoué.",
                errors: body.errors ?? {},
            }
        } catch (error) {
            console.error("Erreur réseau:", error)
            return { ok: false, message: "Erreur de connexion au serveur.", errors: {} }
        }
    }

    const hasRole = (role: string): boolean => {
        return authState.user?.roles.includes(role) || false
    }

    const isAdmin = (): boolean => {
        return hasRole("ROLE_ADMIN") || hasRole("ROLE_SUPER_ADMIN")
    }

    const isModerator = (): boolean => {
        return hasRole("ROLE_MODERATOR") || isAdmin()
    }

    const getDisplayName = (): string => {
        if (authState.user?.firstName && authState.user?.lastName) {
            return `${authState.user.firstName} ${authState.user.lastName}`
        }
        if (authState.user?.firstName) {
            return authState.user.firstName
        }
        if (authState.user?.lastName) {
            return authState.user.lastName
        }
        return authState.user?.email || "Utilisateur"
    }

    const getRoleDisplayName = (): string => {
        if (hasRole("ROLE_SUPER_ADMIN")) return "Super Admin"
        if (hasRole("ROLE_ADMIN")) return "Admin"
        if (hasRole("ROLE_MODERATOR")) return "Modérateur"
        return "Utilisateur"
    }

    const getFullName = (): string => {
        if (authState.user?.firstName && authState.user?.lastName) {
            return `${authState.user.firstName} ${authState.user.lastName}`
        }
        return ""
    }

    const getBookingsCount = (): number => {
        return authState.user?.bookings?.length || 0
    }

    return {
        ...authState,
        logout,
        endSessionAfterAccountDeletion,
        login,
        checkAuthStatus,
        updateUserInfo,
        updateProfile,
        hasRole,
        isAdmin,
        isModerator,
        getDisplayName,
        getRoleDisplayName,
        getFullName,
        getBookingsCount,
    }
}

type AuthContextValue = ReturnType<typeof useAuthState>

const AuthContext = createContext<AuthContextValue | null>(null)

export function AuthProvider({ children }: { children: ReactNode }) {
    const value = useAuthState()
    return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export function useAuth(): AuthContextValue {
    const context = useContext(AuthContext)
    if (!context) {
        throw new Error("useAuth doit être utilisé à l'intérieur de <AuthProvider>")
    }
    return context
}
