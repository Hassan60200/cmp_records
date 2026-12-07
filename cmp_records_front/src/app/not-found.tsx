import type { Metadata } from "next"
import Link from "next/link"
import { CalendarPlus, Home } from "lucide-react"
import { cn } from "@/lib/utils"

// Next.js ajoute lui-même <meta name="robots" content="noindex"> sur une réponse 404
export const metadata: Metadata = {
    title: "Page introuvable",
    description: "La page demandée n'existe pas ou a été déplacée.",
}

const focusRing =
    "outline-none focus-visible:ring-2 focus-visible:ring-yellow-400 focus-visible:ring-offset-2 focus-visible:ring-offset-black"

export default function NotFound() {
    return (
        <main className="flex min-h-[70vh] items-center justify-center bg-black px-4 py-16 text-white">
            <div className="max-w-lg text-center">
                <p className="bg-gradient-to-r from-white via-yellow-400 to-white bg-clip-text text-8xl font-bold text-transparent">
                    404
                </p>
                <h1 className="mt-4 text-3xl font-bold">Page introuvable</h1>
                <p className="mt-4 text-gray-400">
                    La page que vous cherchez n&apos;existe pas ou a été déplacée. Revenez à l&apos;accueil ou réservez
                    directement votre prochaine séance.
                </p>
                <div className="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                    <Link
                        href="/"
                        className={cn(
                            "inline-flex items-center justify-center gap-2 rounded-lg border border-gray-700 px-6 py-3 font-semibold text-white transition-colors hover:border-yellow-400 hover:text-yellow-400",
                            focusRing,
                        )}
                    >
                        <Home className="h-4 w-4" aria-hidden="true" />
                        Retour à l&apos;accueil
                    </Link>
                    <Link
                        href="/booking"
                        className={cn(
                            "inline-flex items-center justify-center gap-2 rounded-lg bg-yellow-400 px-6 py-3 font-semibold text-black transition-colors hover:bg-yellow-500",
                            focusRing,
                        )}
                    >
                        <CalendarPlus className="h-4 w-4" aria-hidden="true" />
                        Réserver une séance
                    </Link>
                </div>
            </div>
        </main>
    )
}
