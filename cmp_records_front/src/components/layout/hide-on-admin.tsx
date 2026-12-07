"use client"

import type { ReactNode } from "react"
import { usePathname } from "next/navigation"

/**
 * Masque son contenu dans l'espace admin (/admin et sous-pages), qui a son propre cadre
 * (barre latérale, en-tête avec « Voir le site ») : sert à la navbar et au pied de page publics.
 */
export function HideOnAdmin({ children }: { children: ReactNode }) {
    const pathname = usePathname()
    const isAdmin = pathname === "/admin" || pathname.startsWith("/admin/")
    return isAdmin ? null : <>{children}</>
}
