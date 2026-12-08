import type { ReactNode } from "react"
import type { Metadata } from "next"

// La page est un composant client : ses métadonnées sont déclarées ici
export const metadata: Metadata = {
    title: "Créer un compte",
    description:
        "Créez votre compte CMP Records pour réserver vos séances en studio.",
}

export default function RegisterLayout({ children }: { children: ReactNode }) {
    return children
}
