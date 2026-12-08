"use client"

import { useEffect } from "react"
import type { ReactNode } from "react"
import { useRouter } from "next/navigation"
import { Loader2 } from "lucide-react"
import { useAuth } from "@/hooks/useAuth"

/**
 * Garde d'ergonomie pour une page hors de l'espace client qui lit des données du compte (même mécanique
 * qu'AccountShell, sans la navigation latérale) : rien n'est rendu avant la vérification de session ; non
 * connecté → /login. La vraie protection reste le JWT exigé par l'API.
 */
export function RequireAuth({ children }: { children: ReactNode }) {
    const router = useRouter()
    const { isLoading, isAuthenticated, user } = useAuth()
    const allowed = isAuthenticated && user !== null

    useEffect(() => {
        if (!isLoading && !allowed) router.replace("/login")
    }, [isLoading, allowed, router])

    if (isLoading || !allowed) {
        return (
            <div className="flex min-h-[60vh] items-center justify-center bg-black text-gray-400" role="status">
                <Loader2 className="mr-2 h-5 w-5 animate-spin text-yellow-400" aria-hidden="true" />
                {isLoading ? "Vérification de votre session…" : "Redirection vers la connexion…"}
            </div>
        )
    }

    return <>{children}</>
}
