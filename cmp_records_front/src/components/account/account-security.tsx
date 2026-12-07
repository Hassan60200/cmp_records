"use client"

import { Clock } from "lucide-react"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { ChangePasswordForm } from "@/components/account/change-password-form"
import { DeleteAccountSection } from "@/components/account/delete-account-section"
import { PersonalDataExport } from "@/components/account/personal-data-export"
import { useAccountSecurity } from "@/hooks/useAccountSecurity"
import { useAuth } from "@/hooks/useAuth"

/**
 * Sécurité et données du compte : changement de mot de passe, export des données, suppression du compte
 * (routes /api/me du back, via useAccountSecurity).
 */
export function AccountSecurity() {
    const { user, hasRole } = useAuth()
    const { changePassword, isChangingPassword, exportPersonalData, isExporting, deleteAccount, isDeleting } =
        useAccountSecurity()

    // AccountShell n'affiche cette page qu'une fois l'utilisateur connu
    if (!user) return null

    return (
        <div className="space-y-6">
            <div>
                <h1 className="text-3xl font-bold text-white">Sécurité</h1>
                <p className="mt-1 text-sm text-gray-400">Mot de passe, données personnelles et suppression du compte.</p>
            </div>

            <ChangePasswordForm isSubmitting={isChangingPassword} onSubmit={changePassword} />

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

            <PersonalDataExport isExporting={isExporting} onExport={exportPersonalData} />

            <DeleteAccountSection
                userId={user.id}
                // Même règle que le back (User::isAdmin : ROLE_ADMIN), qui répondrait 403
                isAdminAccount={hasRole("ROLE_ADMIN")}
                isDeleting={isDeleting}
                onDelete={deleteAccount}
            />
        </div>
    )
}
