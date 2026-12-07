import type { ReactNode } from "react"
import type { Metadata } from "next"

// La page est un composant client : ses métadonnées sont déclarées ici
export const metadata: Metadata = {
    title: "Réserver une séance",
    description:
        "Réservez en ligne votre séance au studio CMP Records : enregistrement, mixage & mastering ou production, par créneaux de 30 minutes.",
}

export default function BookingLayout({ children }: { children: ReactNode }) {
    return children
}
