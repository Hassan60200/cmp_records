import Link from "next/link"
import { Clock, KeyRound, Mail } from "lucide-react"
import { Badge } from "@/components/ui/badge"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"

/**
 * Sécurité du compte. Le back n'expose pas encore de changement de mot de passe pour un utilisateur connecté
 * (ancien + nouveau) : seul le parcours « mot de passe oublié » (POST /forgot/password puis /reset/password) existe.
 * La section est prévue et renvoie vers ce parcours en attendant.
 */
export function AccountSecurity() {
    return (
        <div className="space-y-6">
            <div>
                <h1 className="text-3xl font-bold text-white">Sécurité</h1>
                <p className="mt-1 text-sm text-gray-400">Mot de passe et session de votre compte.</p>
            </div>

            <Card className="border-gray-700 bg-gray-900/50">
                <CardHeader>
                    <div className="flex flex-wrap items-center gap-3">
                        <KeyRound className="h-5 w-5 text-yellow-400" aria-hidden="true" />
                        <CardTitle className="text-white">Changement de mot de passe</CardTitle>
                        <Badge className="border-yellow-400/30 bg-yellow-400/20 text-yellow-400">Bientôt disponible</Badge>
                    </div>
                    <CardDescription className="text-gray-400">
                        Le changement de mot de passe depuis votre espace sera bientôt disponible.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-4 text-sm text-gray-300">
                    <p>
                        En attendant, vous pouvez définir un nouveau mot de passe en passant par la procédure « mot de
                        passe oublié » : vous recevrez un lien de réinitialisation à l&apos;adresse e-mail de votre
                        compte.
                    </p>
                    <Button asChild className="bg-yellow-400 text-black hover:bg-yellow-500">
                        <Link href="/forgot-password">
                            <Mail className="h-4 w-4" aria-hidden="true" />
                            Recevoir un lien de réinitialisation
                        </Link>
                    </Button>
                </CardContent>
            </Card>

            <Card className="border-gray-700 bg-gray-900/50">
                <CardHeader>
                    <div className="flex items-center gap-3">
                        <Clock className="h-5 w-5 text-yellow-400" aria-hidden="true" />
                        <CardTitle className="text-white">Session</CardTitle>
                    </div>
                </CardHeader>
                <CardContent className="text-sm text-gray-300">
                    <p>
                        Par sécurité, votre session expire une heure après la connexion : il vous sera alors demandé de
                        vous reconnecter.
                    </p>
                </CardContent>
            </Card>
        </div>
    )
}
