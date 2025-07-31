"use client"

import { useState, useEffect } from "react"
import { jwtDecode } from "jwt-decode"
import { useRouter } from "next/navigation"

interface JwtPayload {
    username: string
    exp: number
    [key: string]: any
}

// Interface qui correspond exactement à l'entité User Symfony avec les groupes user:read
interface User {
    id: number
    lastName: string | null
    firstName: string | null
    email: string
    cellPhone: string | null
    roles: string[]
    bookings?: any[]
}

interface AuthState {
    isAuthenticated: boolean
    user: User | null
    isLoading: boolean
    token: string | null
}

export function useAuth() {
    const [authState, setAuthState] = useState<AuthState>({
        isAuthenticated: false,
        user: null,
        isLoading: true,
        token: null,
    })
    const router = useRouter()


    useEffect(() => {
        checkAuthStatus()
    }, [])

    const fetchUserInfo = async (token: string, userId: number): Promise<User | null> => {
        try {
            const response = await fetch(`https://localhost:8000/api/users/${userId}`, {
                method: "GET",
                headers: {
                    Authorization: `Bearer ${token}`,
                    "Content-Type": "application/json",
                },
            })

            if (response.ok) {
                const userData = await response.json()
                return userData
            } else {
                console.error("Erreur lors de la récupération des informations utilisateur")
                return null
            }
        } catch (error) {
            console.error("Erreur réseau:", error)
            return null
        }
    }



    const checkAuthStatus = async () => {
        try {
            const token = localStorage.getItem("jwt")
            const email = localStorage.getItem("email")
            const userId = localStorage.getItem("userId")

            if (!token || !email) {
                setAuthState({
                    isAuthenticated: false,
                    user: null,
                    isLoading: false,
                    token: null,
                })
                return
            }

            // Vérifier si le token est expiré
            const decoded = jwtDecode<JwtPayload>(token)
            const currentTime = Date.now() / 1000

            if (decoded.exp < currentTime) {
                // Token expiré, nettoyer le localStorage
                localStorage.removeItem("jwt")
                localStorage.removeItem("email")
                localStorage.removeItem("userId")
                setAuthState({
                    isAuthenticated: false,
                    user: null,
                    isLoading: false,
                    token: null,
                })
                return
            }

            // Token valide, récupérer les informations complètes de l'utilisateur
            if (userId) {
                const userInfo = await fetchUserInfo(token, Number.parseInt(userId))

                if (userInfo) {
                    setAuthState({
                        isAuthenticated: true,
                        user: userInfo,
                        isLoading: false,
                        token: token,
                    })
                } else {
                    // Erreur lors de la récupération des infos, déconnecter
                    localStorage.removeItem("jwt")
                    localStorage.removeItem("email")
                    localStorage.removeItem("userId")
                    setAuthState({
                        isAuthenticated: false,
                        user: null,
                        isLoading: false,
                        token: null,
                    })
                }
            } else {
                // Pas d'ID utilisateur disponible, utiliser les infos basiques du token
                setAuthState({
                    isAuthenticated: true,
                    user: {
                        id: 0,
                        email: email,
                        roles: ["ROLE_USER"],
                        lastName: null,
                        firstName: null,
                        cellPhone: null,
                    },
                    isLoading: false,
                    token: token,
                })
            }
        } catch (error) {
            console.error("Erreur lors de la vérification du token:", error)
            // En cas d'erreur, nettoyer le localStorage
            localStorage.removeItem("jwt")
            localStorage.removeItem("email")
            localStorage.removeItem("userId")
            setAuthState({
                isAuthenticated: false,
                user: null,
                isLoading: false,
                token: null,
            })
        }
    }

    const logout = () => {
        localStorage.removeItem("jwt")
        localStorage.removeItem("email")
        localStorage.removeItem("userId")
        setAuthState({
            isAuthenticated: false,
            user: null,
            isLoading: false,
            token: null,
        })
        // Rediriger vers la page d'accueil
        window.location.href = "/"
    }

    const login = async (token: string, email: string, userId?: number): Promise<void> => {
        localStorage.setItem("jwt", token)
        localStorage.setItem("email", email)
        if (userId) {
            localStorage.setItem("userId", userId.toString())
        }

        let user: any = {
            id: userId || 0,
            email: email,
            roles: ["ROLE_USER"],
            lastName: null,
            firstName: null,
            cellPhone: null,
        }

        if (userId) {
            const userInfo = await fetchUserInfo(token, userId)
            if (userInfo) user = userInfo
        }

        return new Promise((resolve) => {
            setAuthState({
                isAuthenticated: true,
                user,
                isLoading: false,
                token,
            })
            // Laisse le temps à React de rerender
            setTimeout(resolve, 10)
        })
    }


    const updateUserInfo = async () => {
        if (authState.token && authState.user && authState.user.id > 0) {
            const userInfo = await fetchUserInfo(authState.token, authState.user.id)
            if (userInfo) {
                setAuthState((prev) => ({
                    ...prev,
                    user: userInfo,
                }))
            }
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
        login,
        checkAuthStatus,
        updateUserInfo,
        hasRole,
        isAdmin,
        isModerator,
        getDisplayName,
        getRoleDisplayName,
        getFullName,
        getBookingsCount,
    }
}
