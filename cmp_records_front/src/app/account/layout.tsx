import type { ReactNode } from "react"
import type { Metadata } from "next"
import { AccountShell } from "@/components/account/account-shell"

// Espace personnel : pas d'indexation par les moteurs de recherche
export const metadata: Metadata = {
    robots: { index: false, follow: false },
}

// Garde la navbar et le pied de page publics (layout racine) et ajoute la navigation de l'espace client
export default function AccountLayout({ children }: { children: ReactNode }) {
    return <AccountShell>{children}</AccountShell>
}
