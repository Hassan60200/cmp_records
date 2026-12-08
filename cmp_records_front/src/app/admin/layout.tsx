"use client"

import type React from "react"
import { useEffect } from "react"
import { useRouter } from "next/navigation"
import { useAuth } from "@/hooks/useAuth"
import { AdminShell } from "@/components/admin/shell/admin-shell"

// Garde d'ergonomie seulement : la vraie protection est côté API (ROLE_ADMIN sur /admin).
export default function AdminLayout({ children }: { children: React.ReactNode }) {
    const router = useRouter()
    const { isLoading, isAuthenticated, isAdmin } = useAuth()
    const allowed = isAuthenticated && isAdmin()

    useEffect(() => {
        if (isLoading) return
        if (!isAuthenticated) router.replace("/login")
        else if (!allowed) router.replace("/")
    }, [isLoading, isAuthenticated, allowed, router])

    if (isLoading || !allowed) {
        return (
            <div className="flex min-h-[50vh] items-center justify-center text-sm text-muted-foreground">
                Vérification de vos droits…
            </div>
        )
    }

    return <AdminShell>{children}</AdminShell>
}
