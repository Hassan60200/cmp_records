import Link from "next/link"
import { FileText, Mail } from "lucide-react"

interface LegalPageDraftProps {
    title: string
    /** Ce que la page contiendra une fois rédigée (aucun contenu juridique n'est affiché d'ici là) */
    upcomingContent: string
}

/** Page légale provisoire : bandeau « en cours de rédaction », sans faux contenu juridique. */
export function LegalPageDraft({ title, upcomingContent }: LegalPageDraftProps) {
    return (
        <main className="min-h-[60vh] bg-black px-4 py-16 text-white">
            <div className="container mx-auto max-w-3xl space-y-8">
                <div
                    role="note"
                    className="flex items-start gap-3 rounded-lg border border-yellow-400/40 bg-yellow-400/10 p-4 text-yellow-200"
                >
                    <FileText className="mt-0.5 h-5 w-5 shrink-0 text-yellow-400" aria-hidden="true" />
                    <p>
                        <strong className="font-semibold text-yellow-400">Page en cours de rédaction.</strong> Son
                        contenu définitif sera publié prochainement.
                    </p>
                </div>

                <h1 className="text-4xl font-bold">{title}</h1>
                <p className="text-gray-300">{upcomingContent}</p>
                <p className="text-gray-400">
                    Pour toute question en attendant, vous pouvez nous écrire depuis la page contact.
                </p>
                <Link
                    href="/contact"
                    className="inline-flex items-center gap-2 rounded-lg bg-yellow-400 px-4 py-2 font-semibold text-black transition-colors outline-none hover:bg-yellow-500 focus-visible:ring-2 focus-visible:ring-yellow-400 focus-visible:ring-offset-2 focus-visible:ring-offset-black"
                >
                    <Mail className="h-4 w-4" aria-hidden="true" />
                    Nous contacter
                </Link>
            </div>
        </main>
    )
}
