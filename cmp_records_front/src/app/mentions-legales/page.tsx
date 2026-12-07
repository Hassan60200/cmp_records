import type { Metadata } from "next"
import { LegalPageDraft } from "@/components/legal/legal-page-draft"

// Page provisoire : pas d'indexation tant que le contenu n'est pas rédigé
export const metadata: Metadata = {
    title: "Mentions légales",
    description: "Mentions légales du studio CMP Records (page en cours de rédaction).",
    robots: { index: false, follow: true },
}

export default function LegalNoticePage() {
    return (
        <LegalPageDraft
            title="Mentions légales"
            upcomingContent="Cette page présentera l'éditeur du site, son hébergeur et les informations légales du studio CMP Records."
        />
    )
}
