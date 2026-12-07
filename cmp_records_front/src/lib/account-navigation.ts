import { CalendarDays, KeyRound, User } from "lucide-react"
import type { LucideIcon } from "lucide-react"

// Pages de l'espace client (/account) : menu « Mon compte » de la navbar et navigation latérale de l'espace client
export interface AccountNavItem {
    href: string
    label: string
    description: string
    icon: LucideIcon
}

export const ACCOUNT_NAV_ITEMS: readonly AccountNavItem[] = [
    {
        href: "/account/bookings",
        label: "Mes réservations",
        description: "Séances à venir et passées",
        icon: CalendarDays,
    },
    { href: "/account/profile", label: "Mon profil", description: "Nom, prénom et téléphone", icon: User },
    { href: "/account/security", label: "Sécurité", description: "Mot de passe", icon: KeyRound },
]

/** Lien actif : correspondance exacte pour l'accueil, sinon la page ou une de ses sous-pages. */
export function isActivePath(pathname: string, href: string): boolean {
    if (href === "/") return pathname === "/"
    return pathname === href || pathname.startsWith(`${href}/`)
}
