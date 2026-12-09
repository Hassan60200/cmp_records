import type { ReactNode } from "react"
import type { Metadata } from "next"

// La page est un composant client : ses métadonnées sont déclarées ici
export const metadata: Metadata = {
    title: "Choisir un mot de passe",
    description:
        "Choisissez le mot de passe de votre compte CMP Records (nouveau compte ou mot de passe oublié).",
    // Page atteinte par un lien à usage unique (mot de passe oublié ou invitation, token dans l'URL) : pas d'indexation
    robots: { index: false, follow: false },
}

export default function ResetPasswordLayout({ children }: { children: ReactNode }) {
    return children
}
