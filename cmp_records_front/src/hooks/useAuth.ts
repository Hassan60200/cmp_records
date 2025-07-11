"use client"

import { useState, useEffect } from "react"
import { jwtDecode } from "jwt-decode"

interface JwtPayload {
    username: string
    exp: number
    [key: string]: any
}

interface AuthState {
    isAuthenticated: boolean
    user: {
        email: string
    } | null
    isLoading: boolean
}

export function useAuth() {
    const [authState, setAuthState] = useState<AuthState>({
        isAuthenticated: false,
        user: null,
        isLoading: true,
    })

    useEffect(() => {
        checkAuthStatus()
    }, [])

    const checkAuthStatus = () => {
        try {
            const token = localStorage.getItem("jwt")
            const email = localStorage.getItem("email")

            if (!token || !email) {
                setAuthState({
                    isAuthenticated: false,
                    user: null,
                    isLoading: false,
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
                setAuthState({
                    isAuthenticated: false,
                    user: null,
                    isLoading: false,
                })
                return
            }

            // Token valide
            setAuthState({
                isAuthenticated: true,
                user: { email },
                isLoading: false,
            })
        } catch (error) {
            console.error("Erreur lors de la vérification du token:", error)
            // En cas d'erreur, nettoyer le localStorage
            localStorage.removeItem("jwt")
            localStorage.removeItem("email")
            setAuthState({
                isAuthenticated: false,
                user: null,
                isLoading: false,
            })
        }
    }

    const logout = () => {
        localStorage.removeItem("jwt")
        localStorage.removeItem("email")
        setAuthState({
            isAuthenticated: false,
            user: null,
            isLoading: false,
        })
        // Rediriger vers la page d'accueil
        window.location.href = "/"
    }

    const login = (token: string, email: string) => {
        localStorage.setItem("jwt", token)
        localStorage.setItem("email", email)
        setAuthState({
            isAuthenticated: true,
            user: { email },
            isLoading: false,
        })
    }

    return {
        ...authState,
        logout,
        login,
        checkAuthStatus,
    }
}
