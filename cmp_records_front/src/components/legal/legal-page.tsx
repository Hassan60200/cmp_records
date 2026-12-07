import type { ReactNode } from "react"
import { Info } from "lucide-react"
import { cn } from "@/lib/utils"

export interface LegalSection {
    /** Ancre de la section (`/confidentialite#cookies`) : stable, en minuscules, sans accent */
    id: string
    title: string
    content: ReactNode
}

interface LegalPageProps {
    title: string
    /** Date de dernière mise à jour, `YYYY-MM-DD` (date calendaire, sans fuseau) */
    lastUpdated: string
    /** Bandeaux affichés sous le titre (document en cours de finalisation, date d'application…) */
    notices?: ReactNode[]
    intro?: ReactNode
    sections: LegalSection[]
}

const focusRing =
    "outline-none focus-visible:ring-2 focus-visible:ring-yellow-400 focus-visible:ring-offset-2 focus-visible:ring-offset-black"

// Mise en forme du contenu des sections (pas de plugin typography : styles appliqués aux éléments enfants)
const proseClass = cn(
    "space-y-4 leading-relaxed text-gray-300",
    "[&_h3]:pt-2 [&_h3]:text-lg [&_h3]:font-semibold [&_h3]:text-white",
    "[&_ul]:list-disc [&_ul]:space-y-2 [&_ul]:pl-6 [&_ol]:list-decimal [&_ol]:space-y-2 [&_ol]:pl-6",
    "[&_strong]:font-semibold [&_strong]:text-white",
    "[&_a]:rounded-sm [&_a]:text-yellow-400 [&_a]:underline [&_a]:underline-offset-4 [&_a:hover]:text-yellow-300",
    "[&_a]:outline-none [&_a:focus-visible]:ring-2 [&_a:focus-visible]:ring-yellow-400",
)

/** « 2026-12-07 » → « 7 décembre 2026 » (calculé en UTC : la date ne dépend pas du fuseau du serveur). */
function formatLegalDate(isoDate: string): string {
    return new Intl.DateTimeFormat("fr-FR", { dateStyle: "long", timeZone: "UTC" }).format(
        new Date(`${isoDate}T00:00:00Z`),
    )
}

/** Gabarit commun des pages légales : titre, date de mise à jour, sommaire avec ancres, sections numérotées. */
export function LegalPage({ title, lastUpdated, notices = [], intro, sections }: LegalPageProps) {
    return (
        <main className="bg-black px-4 py-16 text-white">
            <article className="container mx-auto max-w-3xl">
                <header className="space-y-4">
                    <h1 className="text-4xl font-bold">{title}</h1>
                    <p className="text-sm text-gray-400">
                        Dernière mise à jour : <time dateTime={lastUpdated}>{formatLegalDate(lastUpdated)}</time>
                    </p>
                </header>

                {notices.map((notice, index) => (
                    <div
                        key={index}
                        role="note"
                        className="mt-6 flex items-start gap-3 rounded-lg border border-yellow-400/40 bg-yellow-400/10 p-4 text-yellow-100"
                    >
                        <Info className="mt-0.5 h-5 w-5 shrink-0 text-yellow-400" aria-hidden="true" />
                        <div className="space-y-2">{notice}</div>
                    </div>
                ))}

                {intro && <div className={cn(proseClass, "mt-8")}>{intro}</div>}

                <nav aria-labelledby="legal-toc-title" className="mt-10 rounded-lg border border-gray-800 bg-gray-900/50 p-6">
                    <h2 id="legal-toc-title" tabIndex={-1} className={cn("scroll-mt-24 rounded-sm text-lg font-semibold", focusRing)}>
                        Sommaire
                    </h2>
                    <ol className="mt-4 space-y-2 text-gray-300">
                        {sections.map((section, index) => (
                            <li key={section.id}>
                                <a
                                    href={`#${section.id}`}
                                    className={cn("rounded-sm hover:text-yellow-400 transition-colors", focusRing)}
                                >
                                    {index + 1}. {section.title}
                                </a>
                            </li>
                        ))}
                    </ol>
                </nav>

                {sections.map((section, index) => (
                    <section
                        key={section.id}
                        aria-labelledby={section.id}
                        className="mt-12 border-t border-gray-800 pt-8"
                    >
                        {/* tabIndex -1 : la cible de l'ancre peut recevoir le focus (lecteurs d'écran, clavier) */}
                        <h2 id={section.id} tabIndex={-1} className={cn("scroll-mt-24 rounded-sm text-2xl font-bold", focusRing)}>
                            {index + 1}. {section.title}
                        </h2>
                        <div className={cn(proseClass, "mt-4")}>{section.content}</div>
                        <p className="mt-6 text-sm">
                            <a href="#legal-toc-title" className={cn("rounded-sm text-gray-400 hover:text-yellow-400", focusRing)}>
                                Retour au sommaire
                            </a>
                        </p>
                    </section>
                ))}
            </article>
        </main>
    )
}

/** Bandeau des pages dont le texte n'est pas encore complet ni validé juridiquement. */
export function LegalDraftNotice() {
    return (
        <p>
            <strong className="font-semibold text-yellow-400">Document en cours de finalisation.</strong> Les passages
            surlignés (« À COMPLÉTER », « À VALIDER ») seront complétés ou validés avant la mise en ligne définitive.
        </p>
    )
}
