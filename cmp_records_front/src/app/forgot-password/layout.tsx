import type { ReactNode } from "react"
import type { Metadata } from "next"

// La page est un composant client : ses métadonnées sont déclarées ici
export const metadata: Metadata = {
    title: "Mot de passe oublié",
    description:
        "Recevez par e-mail un lien pour réinitialiser le mot de passe de votre compte CMP Records.",
}

export default function ForgotPasswordLayout({ children }: { children: ReactNode }) {
    return children
}
