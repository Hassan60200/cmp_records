import type { ReactNode } from "react"
import type { Metadata } from "next"

// La page est un composant client : ses métadonnées sont déclarées ici
export const metadata: Metadata = {
    title: "Connexion",
    description:
        "Connectez-vous à votre espace client CMP Records pour gérer vos réservations.",
}

export default function LoginLayout({ children }: { children: ReactNode }) {
    return children
}
