import { AudioLines, Headphones, Mic, Music } from "lucide-react"
import type { LucideProps } from "lucide-react"

/**
 * Icône d'un service d'après son slug (services historiques), icône générique pour un service créé depuis
 * l'administration. Décorative par défaut (aria-hidden) : le nom du service est toujours écrit à côté.
 */
export function ServiceIcon({ slug, ...props }: LucideProps & { slug: string }) {
    const iconProps: LucideProps = { "aria-hidden": true, ...props }
    switch (slug) {
        case "recording":
            return <Mic {...iconProps} />
        case "mixing":
            return <Headphones {...iconProps} />
        case "production":
            return <Music {...iconProps} />
        default:
            return <AudioLines {...iconProps} />
    }
}
