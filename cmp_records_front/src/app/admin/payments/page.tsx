import { Card, CardContent } from "@/components/ui/card"
import { CreditCard } from "lucide-react"

// Pas encore d'endpoint de paiement côté back : état vide plutôt que des données inventées.
export default function PaymentsPage() {
    return (
        <div className="space-y-6">
            {/* Header */}
            <div className="flex items-center justify-center mt-5">
                <div>
                    <h1 className="text-3xl font-bold text-white">Gestion des paiements</h1>
                    <p className="text-gray-400 mt-2">Suivez tous les paiements et transactions</p>
                </div>
            </div>

            <Card className="bg-gray-900/50 border-gray-700">
                <CardContent className="p-8 text-center">
                    <CreditCard className="h-12 w-12 text-yellow-400 mb-4 mx-auto" aria-hidden="true" />
                    <h2 className="text-lg font-semibold text-white">Paiements bientôt disponibles</h2>
                    <p className="text-sm text-gray-400 mt-2">
                        Le suivi des paiements n&apos;est pas encore en place. Il apparaîtra ici dès qu&apos;il sera disponible.
                    </p>
                </CardContent>
            </Card>
        </div>
    )
}
