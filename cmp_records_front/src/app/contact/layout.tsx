import type { ReactNode } from "react"
import type { Metadata } from "next"

// La page est un composant client : ses métadonnées sont déclarées ici
export const metadata: Metadata = {
    title: "Contact",
    description:
        "Contactez le studio CMP Records pour une question, un devis ou un projet musical.",
}

export default function ContactLayout({ children }: { children: ReactNode }) {
    return children
}
