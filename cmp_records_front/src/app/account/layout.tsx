import type { ReactNode } from "react"
import { AccountShell } from "@/components/account/account-shell"

// Garde la navbar et le pied de page publics (layout racine) et ajoute la navigation de l'espace client
export default function AccountLayout({ children }: { children: ReactNode }) {
    return <AccountShell>{children}</AccountShell>
}
