import Link from "next/link"
import { ExternalLink } from "lucide-react"

/**
 * Lien vers /cgv depuis un formulaire : ouvert dans un nouvel onglet pour ne pas perdre la saisie en cours
 * (annoncé aux lecteurs d'écran), comme PrivacyPolicyLink.
 */
export function CgvLink() {
    return (
        <Link
            href="/cgv"
            target="_blank"
            rel="noopener noreferrer"
            className="inline-flex items-center gap-1 rounded-sm text-yellow-400 underline underline-offset-4 outline-none hover:text-yellow-300 focus-visible:ring-2 focus-visible:ring-yellow-400"
        >
            conditions générales de vente
            <ExternalLink className="h-3 w-3" aria-hidden="true" />
            <span className="sr-only"> (s&apos;ouvre dans un nouvel onglet)</span>
        </Link>
    )
}
