"use client"

import { Fragment, useState } from "react"
import Link from "next/link"
import { usePathname } from "next/navigation"
import { ChevronRight, Globe, LogOut, Menu, PanelLeftClose, PanelLeftOpen } from "lucide-react"
import { Avatar, AvatarFallback } from "@/components/ui/avatar"
import { Button } from "@/components/ui/button"
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu"
import { Sheet, SheetContent, SheetHeader, SheetTitle, SheetTrigger } from "@/components/ui/sheet"
import { AdminSidebarNav } from "@/components/admin/shell/admin-sidebar-nav"
import { useAuth } from "@/hooks/useAuth"
import type { AdminCounters } from "@/hooks/useAdminCounters"
import { getAdminBreadcrumbs, getAdminPageTitle } from "@/lib/admin-navigation"

const focusRing =
    "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-yellow-400 focus-visible:ring-offset-2 focus-visible:ring-offset-black"

const initialsOf = (firstName: string | null, lastName: string | null, email: string): string => {
    const initials = `${firstName?.trim().charAt(0) ?? ""}${lastName?.trim().charAt(0) ?? ""}`
    return (initials || email.charAt(0)).toUpperCase()
}

/**
 * En-tête de l'espace admin : menu mobile (tiroir), bouton de repli de la barre latérale (desktop),
 * fil d'Ariane, titre de la page (seul h1 de la page), lien vers le site public et menu utilisateur.
 */
export function AdminHeader({
    counters,
    collapsed,
    onToggleCollapsed,
    sidebarId,
}: {
    counters: AdminCounters
    collapsed: boolean
    onToggleCollapsed: () => void
    sidebarId: string
}) {
    const pathname = usePathname()
    const { user, logout, getDisplayName, getRoleDisplayName } = useAuth()
    const [mobileOpen, setMobileOpen] = useState(false)
    const breadcrumbs = getAdminBreadcrumbs(pathname)
    const title = getAdminPageTitle(pathname)

    return (
        <header className="sticky top-0 z-40 border-b border-gray-800 bg-black/95 backdrop-blur-sm">
            <div className="flex min-h-16 items-center gap-3 px-4 py-2 md:px-6">
                {/* Mobile : navigation dans un tiroir */}
                <Sheet open={mobileOpen} onOpenChange={setMobileOpen}>
                    <SheetTrigger asChild>
                        <Button
                            variant="ghost"
                            size="icon"
                            className={`md:hidden text-gray-300 hover:bg-gray-800 hover:text-yellow-400 ${focusRing}`}
                            aria-label="Ouvrir la navigation de l'administration"
                        >
                            <Menu className="h-5 w-5" aria-hidden="true" />
                        </Button>
                    </SheetTrigger>
                    <SheetContent
                        side="left"
                        aria-describedby={undefined}
                        className="w-72 overflow-y-auto border-gray-800 bg-gray-950 p-0 text-white"
                    >
                        <SheetHeader className="border-b border-gray-800 px-4 py-4">
                            <SheetTitle className="text-white">Administration</SheetTitle>
                        </SheetHeader>
                        <div className="px-3 pb-6">
                            <AdminSidebarNav counters={counters} onNavigate={() => setMobileOpen(false)} idPrefix="mobile" />
                        </div>
                    </SheetContent>
                </Sheet>

                {/* Desktop : barre latérale repliable en icônes seules */}
                <Button
                    variant="ghost"
                    size="icon"
                    className={`hidden md:inline-flex text-gray-300 hover:bg-gray-800 hover:text-yellow-400 ${focusRing}`}
                    onClick={onToggleCollapsed}
                    aria-controls={sidebarId}
                    aria-expanded={!collapsed}
                    aria-label={collapsed ? "Déplier la barre latérale" : "Replier la barre latérale"}
                >
                    {collapsed ? (
                        <PanelLeftOpen className="h-5 w-5" aria-hidden="true" />
                    ) : (
                        <PanelLeftClose className="h-5 w-5" aria-hidden="true" />
                    )}
                </Button>

                <div className="min-w-0 flex-1">
                    <nav aria-label="Fil d'Ariane">
                        <ol className="flex flex-wrap items-center gap-1 text-xs text-gray-400">
                            {breadcrumbs.map((crumb, index) => {
                                const isLast = index === breadcrumbs.length - 1
                                return (
                                    <Fragment key={crumb.href}>
                                        {index > 0 && (
                                            <li aria-hidden="true" className="flex items-center">
                                                <ChevronRight className="h-3 w-3" />
                                            </li>
                                        )}
                                        <li>
                                            {isLast ? (
                                                <span aria-current="page" className="text-gray-200">
                                                    {crumb.label}
                                                </span>
                                            ) : (
                                                <Link
                                                    href={crumb.href}
                                                    className={`rounded-sm hover:text-yellow-400 ${focusRing}`}
                                                >
                                                    {crumb.label}
                                                </Link>
                                            )}
                                        </li>
                                    </Fragment>
                                )
                            })}
                        </ol>
                    </nav>
                    <h1 className="truncate text-xl font-bold text-white md:text-2xl">{title}</h1>
                </div>

                <Button
                    asChild
                    variant="outline"
                    size="sm"
                    className={`border-gray-700 bg-transparent text-gray-300 hover:bg-gray-800 hover:text-yellow-400 ${focusRing}`}
                >
                    <Link href="/">
                        <Globe className="h-4 w-4" aria-hidden="true" />
                        <span className="sr-only sm:not-sr-only">Voir le site</span>
                    </Link>
                </Button>

                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button
                            variant="ghost"
                            className={`h-auto gap-2 px-2 py-1 text-gray-200 hover:bg-gray-800 hover:text-white ${focusRing}`}
                            aria-label={`Menu de ${getDisplayName()}`}
                        >
                            <Avatar className="h-8 w-8">
                                <AvatarFallback className="bg-yellow-400 text-xs font-semibold text-black">
                                    {user ? initialsOf(user.firstName, user.lastName, user.email) : "?"}
                                </AvatarFallback>
                            </Avatar>
                            <span className="hidden max-w-32 truncate text-sm lg:inline">{getDisplayName()}</span>
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" className="w-56 border-gray-700 bg-gray-900">
                        <DropdownMenuLabel className="text-gray-300">
                            <div className="flex flex-col">
                                <span className="truncate">{getDisplayName()}</span>
                                {user && <span className="truncate text-xs font-normal text-gray-400">{user.email}</span>}
                                <span className="text-xs font-normal text-yellow-400">{getRoleDisplayName()}</span>
                            </div>
                        </DropdownMenuLabel>
                        <DropdownMenuSeparator className="bg-gray-700" />
                        <DropdownMenuItem
                            onSelect={() => void logout()}
                            className="cursor-pointer text-red-400 focus:bg-gray-800 focus:text-red-300"
                        >
                            <LogOut className="mr-2 h-4 w-4" aria-hidden="true" />
                            Se déconnecter
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </header>
    )
}
