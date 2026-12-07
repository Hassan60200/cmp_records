import type { Metadata } from "next"
import { LegalPageDraft } from "@/components/legal/legal-page-draft"

// Page provisoire : pas d'indexation tant que le contenu n'est pas rédigé
export const metadata: Metadata = {
    title: "Politique de confidentialité",
    description: "Politique de confidentialité du studio CMP Records (page en cours de rédaction).",
    robots: { index: false, follow: true },
}

export default function PrivacyPolicyPage() {
    return (
        <LegalPageDraft
            title="Politique de confidentialité"
            upcomingContent="Cette page détaillera les données personnelles collectées par CMP Records (compte, réservations, messages de contact), leur usage, leur durée de conservation et vos droits."
        />
    )
}
