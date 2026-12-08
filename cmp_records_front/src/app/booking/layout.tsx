import type { ReactNode } from "react"
import type { Metadata } from "next"

// La page est un composant client : ses métadonnées sont déclarées ici
// Le modèle de titre est repris ici : un titre simple dans ce layout l'interromprait pour les pages enfants
// (/booking/success, /booking/cancel).
export const metadata: Metadata = {
    title: { default: "Réserver une séance", template: "%s | CMP Records" },
    description:
        "Réservez en ligne votre séance au studio CMP Records : enregistrement, mixage & mastering ou production, par créneaux de 30 minutes.",
}

export default function BookingLayout({ children }: { children: ReactNode }) {
    return children
}
