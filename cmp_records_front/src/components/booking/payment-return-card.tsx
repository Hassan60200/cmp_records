import type { ReactNode } from "react"
import type { LucideIcon } from "lucide-react"
import { Card, CardContent } from "@/components/ui/card"
import { cn } from "@/lib/utils"

interface PaymentReturnCardProps {
    icon: LucideIcon
    iconClassName?: string
    title: string
    /** Zone annoncée aux lecteurs d'écran à chaque changement d'état (status) ou immédiatement (alert). */
    role?: "status" | "alert"
    children: ReactNode
    actions?: ReactNode
}

/** Cadre commun des pages de retour du paiement (/booking/success, /booking/cancel). */
export function PaymentReturnCard({ icon: Icon, iconClassName, title, role = "status", children, actions }: PaymentReturnCardProps) {
    return (
        <div className="min-h-[70vh] bg-black px-4 py-12 text-white">
            <Card className="mx-auto max-w-xl border-gray-700 bg-gray-900/50">
                <CardContent className="space-y-6 p-8 text-center">
                    <div role={role} aria-live={role === "status" ? "polite" : "assertive"} className="space-y-4">
                        <Icon className={cn("mx-auto h-12 w-12", iconClassName)} aria-hidden="true" />
                        <h1 className="text-2xl font-bold">{title}</h1>
                        <div className="space-y-2 text-sm text-gray-300">{children}</div>
                    </div>
                    {actions && <div className="flex flex-wrap justify-center gap-3">{actions}</div>}
                </CardContent>
            </Card>
        </div>
    )
}
