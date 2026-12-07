"use client"

import { useState } from "react"
import type { ReactNode } from "react"
import Image from "next/image"
import Link from "next/link"
import { AdminHeader } from "@/components/admin/shell/admin-header"
import { AdminSidebarNav } from "@/components/admin/shell/admin-sidebar-nav"
import { useAdminCounters } from "@/hooks/useAdminCounters"
import { ADMIN_HOME } from "@/lib/admin-navigation"
import { cn } from "@/lib/utils"

const SIDEBAR_ID = "admin-sidebar"

/**
 * Cadre du back-office : barre latérale fixe à gauche (desktop, repliable en icônes seules),
 * en-tête (tiroir de navigation sur mobile, fil d'Ariane, titre, menu utilisateur) et contenu.
 */
export function AdminShell({ children }: { children: ReactNode }) {
    const [collapsed, setCollapsed] = useState(false)
    const counters = useAdminCounters()

    return (
        <div className="min-h-screen bg-black text-white md:flex">
            <a
                href="#admin-main"
                className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-yellow-400 focus:px-4 focus:py-2 focus:text-black"
            >
                Aller au contenu
            </a>

            <aside
                id={SIDEBAR_ID}
                aria-label="Barre latérale de l'administration"
                className={cn(
                    "sticky top-0 hidden h-screen shrink-0 flex-col border-r border-gray-800 bg-gray-950 transition-[width] duration-200 md:flex",
                    collapsed ? "w-16" : "w-64",
                )}
            >
                <Link
                    href={ADMIN_HOME}
                    className={cn(
                        "flex h-16 shrink-0 items-center gap-2 border-b border-gray-800 outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-yellow-400",
                        collapsed ? "justify-center px-2" : "px-4",
                    )}
                >
                    <Image src="/cmp_records_logo.jpg" alt="" width={32} height={32} className="h-8 w-auto" />
                    <span className={cn("flex flex-col leading-tight", collapsed && "sr-only")}>
                        <span className="font-bold text-white">CMP Records</span>
                        <span className="text-xs text-gray-400">Administration</span>
                    </span>
                </Link>
                <div className={cn("flex-1 overflow-y-auto py-4", collapsed ? "px-2" : "px-3")}>
                    <AdminSidebarNav counters={counters} collapsed={collapsed} idPrefix="desktop" />
                </div>
            </aside>

            <div className="flex min-w-0 flex-1 flex-col">
                <AdminHeader
                    counters={counters}
                    collapsed={collapsed}
                    onToggleCollapsed={() => setCollapsed((value) => !value)}
                    sidebarId={SIDEBAR_ID}
                />
                <main id="admin-main" tabIndex={-1} className="flex-1 p-4 outline-none md:p-6">
                    {children}
                </main>
            </div>
        </div>
    )
}
