"use client"

import { useEffect } from "react"
import type { ReactNode } from "react"
import { useRouter } from "next/navigation"
import { Loader2 } from "lucide-react"
import { useAuth } from "@/hooks/useAuth"
import { AccountSidebarNav } from "@/components/account/account-sidebar-nav"

/**
 * Cadre de l'espace client (/account) : garde d'accès puis navigation latérale + contenu.
 * Garde d'ergonomie seulement (la vraie protection est le JWT exigé par l'API) : tant que la session n'est pas
 * vérifiée, rien de l'espace client n'est rendu ; non connecté → /login (même mécanique que le layout admin).
 */
export function AccountShell({ children }: { children: ReactNode }) {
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

    return (
        <div className="min-h-screen bg-black text-white">
            <div className="container mx-auto flex flex-col gap-8 px-4 py-8 md:flex-row">
                <aside className="md:w-60 md:shrink-0">
                    <AccountSidebarNav />
                </aside>
                <div className="min-w-0 flex-1">{children}</div>
            </div>
        </div>
    )
}
