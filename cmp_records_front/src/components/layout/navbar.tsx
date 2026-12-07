"use client"

import { useState } from "react"
import type { ReactNode } from "react"
import Link from "next/link"
import Image from "next/image"
import { usePathname } from "next/navigation"
import { Button } from "@/components/ui/button"
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu"
import { Sheet, SheetClose, SheetContent, SheetHeader, SheetTitle, SheetTrigger } from "@/components/ui/sheet"
import { Badge } from "@/components/ui/badge"
import { CalendarPlus, ChevronDown, Home, Loader2, LogOut, Menu, Phone, Shield, User } from "lucide-react"
import { useAuth } from "@/hooks/useAuth"
import { ACCOUNT_NAV_ITEMS, isActivePath } from "@/lib/account-navigation"
import { cn } from "@/lib/utils"

const NAV_LINKS = [
    { href: "/", label: "Accueil", icon: Home },
    { href: "/contact", label: "Contact", icon: Phone },
] as const

const BOOKING_HREF = "/booking"

// Anneau de focus visible sur fond noir, commun aux liens de la barre
const focusRing =
    "outline-none focus-visible:ring-2 focus-visible:ring-yellow-400 focus-visible:ring-offset-2 focus-visible:ring-offset-black"

export function DynamicNavbar() {
    const pathname = usePathname()
    const { isAuthenticated, user, isLoading, logout, isAdmin, isModerator, getDisplayName, getRoleDisplayName } =
        useAuth()
    const [isMobileMenuOpen, setIsMobileMenuOpen] = useState(false)

    const isLoggedIn = isAuthenticated && user !== null
    // Même condition qu'avant pour l'accès à l'espace admin
    const canSeeAdmin = isLoggedIn && (isAdmin() || isModerator())
    const isBookingActive = isActivePath(pathname, BOOKING_HREF)

    const handleLogout = () => {
        setIsMobileMenuOpen(false)
        void logout()
    }

    const roleBadgeClass = isAdmin()
        ? "bg-yellow-400/20 text-yellow-400 border-yellow-400/30"
        : isModerator()
          ? "bg-blue-400/20 text-blue-400 border-blue-400/30"
          : "bg-gray-400/20 text-gray-400 border-gray-400/30"

    return (
        <header className="sticky top-0 z-50 border-b border-gray-800 bg-black/95 backdrop-blur-sm">
            <nav aria-label="Navigation principale" className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div className="flex h-16 items-center justify-between gap-4">
                    <Link href="/" className={cn("flex items-center space-x-2 rounded-md", focusRing)}>
                        <Image
                            src="/cmp_records_logo.jpg"
                            alt=""
                            width={40}
                            height={40}
                            className="h-10 w-auto"
                        />
                        <span className="sr-only text-xl font-bold text-white sm:not-sr-only">CMP Records</span>
                    </Link>

                    {/* Liens principaux (desktop) */}
                    <ul className="hidden items-center gap-2 md:flex">
                        {NAV_LINKS.map((link) => {
                            const active = isActivePath(pathname, link.href)
                            return (
                                <li key={link.href}>
                                    <Link
                                        href={link.href}
                                        aria-current={active ? "page" : undefined}
                                        className={cn(
                                            "flex items-center gap-1.5 rounded-md px-3 py-2 text-sm font-medium transition-colors",
                                            active
                                                ? "bg-yellow-400/10 text-yellow-400"
                                                : "text-gray-300 hover:text-yellow-400",
                                            focusRing,
                                        )}
                                    >
                                        <link.icon className="h-4 w-4" aria-hidden="true" />
                                        {link.label}
                                    </Link>
                                </li>
                            )
                        })}
                    </ul>

                    {/* Réserver + compte (desktop) */}
                    <div className="hidden items-center gap-3 md:flex">
                        <Button
                            asChild
                            className={cn(
                                "bg-yellow-400 font-semibold text-black hover:bg-yellow-500",
                                isBookingActive && "ring-2 ring-yellow-200",
                                focusRing,
                            )}
                        >
                            <Link href={BOOKING_HREF} aria-current={isBookingActive ? "page" : undefined}>
                                <CalendarPlus className="h-4 w-4" aria-hidden="true" />
                                Réserver
                            </Link>
                        </Button>

                        {isLoading ? (
                            <span className="flex items-center gap-2 text-sm text-gray-400" role="status">
                                <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />
                                Chargement…
                            </span>
                        ) : isLoggedIn ? (
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button
                                        variant="ghost"
                                        className={cn(
                                            "text-white hover:bg-gray-800 hover:text-yellow-400",
                                            isActivePath(pathname, "/account") && "text-yellow-400",
                                            focusRing,
                                        )}
                                    >
                                        <User className="h-4 w-4" aria-hidden="true" />
                                        Mon compte
                                        <ChevronDown className="h-4 w-4" aria-hidden="true" />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end" className="w-60 border-gray-700 bg-gray-900">
                                    <DropdownMenuLabel className="text-gray-300">
                                        <span className="block truncate">{getDisplayName()}</span>
                                        <span className="block truncate text-xs font-normal text-gray-400">
                                            {user.email}
                                        </span>
                                    </DropdownMenuLabel>
                                    <DropdownMenuSeparator className="bg-gray-700" />
                                    {ACCOUNT_NAV_ITEMS.map((item) => {
                                        const active = isActivePath(pathname, item.href)
                                        return (
                                            <DropdownMenuItem key={item.href} asChild>
                                                <Link
                                                    href={item.href}
                                                    aria-current={active ? "page" : undefined}
                                                    className={cn(
                                                        "cursor-pointer text-gray-300 focus:bg-gray-800 focus:text-white",
                                                        active && "text-yellow-400",
                                                    )}
                                                >
                                                    <item.icon className="h-4 w-4" aria-hidden="true" />
                                                    {item.label}
                                                </Link>
                                            </DropdownMenuItem>
                                        )
                                    })}
                                    {canSeeAdmin && (
                                        <>
                                            <DropdownMenuSeparator className="bg-gray-700" />
                                            <DropdownMenuItem asChild>
                                                <Link
                                                    href="/admin"
                                                    className="cursor-pointer text-gray-300 focus:bg-gray-800 focus:text-white"
                                                >
                                                    <Shield className="h-4 w-4" aria-hidden="true" />
                                                    Espace admin
                                                </Link>
                                            </DropdownMenuItem>
                                        </>
                                    )}
                                    <DropdownMenuSeparator className="bg-gray-700" />
                                    <DropdownMenuItem
                                        onSelect={handleLogout}
                                        className="cursor-pointer text-red-400 focus:bg-gray-800 focus:text-red-300"
                                    >
                                        <LogOut className="h-4 w-4" aria-hidden="true" />
                                        Se déconnecter
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        ) : (
                            <>
                                <Button
                                    asChild
                                    variant="ghost"
                                    className={cn("text-white hover:bg-gray-800 hover:text-yellow-400", focusRing)}
                                >
                                    <Link href="/login" aria-current={pathname === "/login" ? "page" : undefined}>
                                        Connexion
                                    </Link>
                                </Button>
                                <Button
                                    asChild
                                    variant="outline"
                                    className={cn(
                                        "border-yellow-400/60 bg-transparent text-yellow-400 hover:bg-yellow-400/10 hover:text-yellow-300",
                                        focusRing,
                                    )}
                                >
                                    <Link href="/register" aria-current={pathname === "/register" ? "page" : undefined}>
                                        S&apos;inscrire
                                    </Link>
                                </Button>
                            </>
                        )}
                    </div>

                    {/* Mobile : Réserver toujours visible + tiroir */}
                    <div className="flex items-center gap-2 md:hidden">
                        <Button
                            asChild
                            size="sm"
                            className={cn("bg-yellow-400 font-semibold text-black hover:bg-yellow-500", focusRing)}
                        >
                            <Link href={BOOKING_HREF} aria-current={isBookingActive ? "page" : undefined}>
                                Réserver
                            </Link>
                        </Button>
                        <Sheet open={isMobileMenuOpen} onOpenChange={setIsMobileMenuOpen}>
                            <SheetTrigger asChild>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Ouvrir le menu"
                                    className={cn("text-white hover:bg-gray-800 hover:text-yellow-400", focusRing)}
                                >
                                    <Menu className="h-6 w-6" aria-hidden="true" />
                                </Button>
                            </SheetTrigger>
                            <SheetContent
                                side="right"
                                className="w-80 overflow-y-auto border-gray-700 bg-gray-900 text-white"
                            >
                                <SheetHeader className="border-b border-gray-700">
                                    <SheetTitle className="flex items-center gap-2 text-white">
                                        <Image
                                            src="/cmp_records_logo.jpg"
                                            alt=""
                                            width={32}
                                            height={32}
                                            className="h-8 w-auto"
                                        />
                                        CMP Records
                                    </SheetTitle>
                                </SheetHeader>

                                <nav aria-label="Navigation mobile" className="flex flex-1 flex-col gap-6 px-4 pb-6">
                                    <ul className="space-y-1">
                                        {NAV_LINKS.map((link) => (
                                            <li key={link.href}>
                                                <MobileLink
                                                    href={link.href}
                                                    active={isActivePath(pathname, link.href)}
                                                >
                                                    <link.icon className="h-5 w-5" aria-hidden="true" />
                                                    {link.label}
                                                </MobileLink>
                                            </li>
                                        ))}
                                        <li>
                                            <MobileLink href={BOOKING_HREF} active={isBookingActive}>
                                                <CalendarPlus className="h-5 w-5" aria-hidden="true" />
                                                Réserver une séance
                                            </MobileLink>
                                        </li>
                                    </ul>

                                    <div className="border-t border-gray-700 pt-6">
                                        {isLoading ? (
                                            <p className="flex items-center gap-2 p-2 text-gray-400" role="status">
                                                <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />
                                                Chargement…
                                            </p>
                                        ) : isLoggedIn ? (
                                            <div className="space-y-4">
                                                <div className="rounded-lg bg-gray-800 p-3">
                                                    <p className="truncate font-medium text-white">{getDisplayName()}</p>
                                                    <p className="truncate text-sm text-gray-400">{user.email}</p>
                                                    <Badge variant="secondary" className={cn("mt-2 text-xs", roleBadgeClass)}>
                                                        {getRoleDisplayName()}
                                                    </Badge>
                                                </div>
                                                <p className="px-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                                    Mon compte
                                                </p>
                                                <ul className="space-y-1">
                                                    {ACCOUNT_NAV_ITEMS.map((item) => (
                                                        <li key={item.href}>
                                                            <MobileLink
                                                                href={item.href}
                                                                active={isActivePath(pathname, item.href)}
                                                            >
                                                                <item.icon className="h-5 w-5" aria-hidden="true" />
                                                                {item.label}
                                                            </MobileLink>
                                                        </li>
                                                    ))}
                                                    {canSeeAdmin && (
                                                        <li>
                                                            <MobileLink href="/admin" active={false}>
                                                                <Shield className="h-5 w-5" aria-hidden="true" />
                                                                Espace admin
                                                            </MobileLink>
                                                        </li>
                                                    )}
                                                </ul>
                                                <Button
                                                    onClick={handleLogout}
                                                    variant="ghost"
                                                    className={cn(
                                                        "w-full justify-start text-red-400 hover:bg-gray-800 hover:text-red-300",
                                                        focusRing,
                                                    )}
                                                >
                                                    <LogOut className="h-5 w-5" aria-hidden="true" />
                                                    Se déconnecter
                                                </Button>
                                            </div>
                                        ) : (
                                            <div className="space-y-3">
                                                <SheetClose asChild>
                                                    <Button
                                                        asChild
                                                        variant="ghost"
                                                        className={cn(
                                                            "w-full text-white hover:bg-gray-800 hover:text-yellow-400",
                                                            focusRing,
                                                        )}
                                                    >
                                                        <Link href="/login">Connexion</Link>
                                                    </Button>
                                                </SheetClose>
                                                <SheetClose asChild>
                                                    <Button
                                                        asChild
                                                        variant="outline"
                                                        className={cn(
                                                            "w-full border-yellow-400/60 bg-transparent text-yellow-400 hover:bg-yellow-400/10",
                                                            focusRing,
                                                        )}
                                                    >
                                                        <Link href="/register">S&apos;inscrire</Link>
                                                    </Button>
                                                </SheetClose>
                                            </div>
                                        )}
                                    </div>
                                </nav>
                            </SheetContent>
                        </Sheet>
                    </div>
                </div>
            </nav>
        </header>
    )
}

// Lien du tiroir mobile : ferme le tiroir au clic, surligne la page courante
function MobileLink({ href, active, children }: { href: string; active: boolean; children: ReactNode }) {
    return (
        <SheetClose asChild>
            <Link
                href={href}
                aria-current={active ? "page" : undefined}
                className={cn(
                    "flex items-center gap-3 rounded-lg p-2 transition-colors",
                    active ? "bg-yellow-400/10 text-yellow-400" : "text-gray-300 hover:bg-gray-800 hover:text-yellow-400",
                    focusRing,
                )}
            >
                {children}
            </Link>
        </SheetClose>
    )
}
