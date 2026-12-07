import type { ReactNode } from "react"
import type { Metadata } from "next"

// La page est un composant client : ses métadonnées sont déclarées ici
export const metadata: Metadata = {
    title: "Nouveau mot de passe",
    description:
        "Choisissez un nouveau mot de passe pour votre compte CMP Records.",
    // Page atteinte par un lien à usage unique (token dans l'URL) : pas d'indexation
    robots: { index: false, follow: false },
}

export default function ResetPasswordLayout({ children }: { children: ReactNode }) {
    return children
}
