import type { Metadata } from "next"
import { AccountProfile } from "@/components/account/account-profile"

export const metadata: Metadata = {
    title: "Mon profil",
    description: "Vos informations personnelles sur CMP Records.",
}

export default function AccountProfilePage() {
    return <AccountProfile />
}
