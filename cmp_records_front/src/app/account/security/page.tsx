import type { Metadata } from "next"
import { AccountSecurity } from "@/components/account/account-security"

export const metadata: Metadata = {
    title: "Sécurité",
    description: "Mot de passe, export de vos données et suppression de votre compte CMP Records.",
}

export default function AccountSecurityPage() {
    return <AccountSecurity />
}
