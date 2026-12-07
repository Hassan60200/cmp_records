"use client"

import { useState } from "react"
import Link from "next/link"
import Image from "next/image"
import { Button } from "@/components/ui/button"
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu"
import { Sheet, SheetContent, SheetTrigger } from "@/components/ui/sheet"
import { Badge } from "@/components/ui/badge"
import { Menu, User, LogOut, Settings, Calendar, Shield, Phone, Home, Loader2, Crown, UserCheck, ChevronDown, Users, MessageSquare ,CreditCard, ChartColumn, Clock } from "lucide-react"
import { useAuth } from "@/hooks/useAuth"

export function DynamicNavbar() {
    const { isAuthenticated, user, isLoading, logout, isAdmin, isModerator, getDisplayName, getRoleDisplayName } =
        useAuth()
    const [isMobileMenuOpen, setIsMobileMenuOpen] = useState(false)
    const handleLogout = () => {
        void logout()
        setIsMobileMenuOpen(false)
    }

    const closeMobileMenu = () => {
        setIsMobileMenuOpen(false)
    }

    // Navigation links
    const navLinks = [
        { href: "/", label: "Accueil", icon: Home },
        { href: "/booking", label: "Réservation", icon: Calendar },
        { href: "/contact", label: "Contact", icon: Phone },
    ]

    // Pages d'administration (il n'existe pas de page /admin)
    const adminLinks = [
        { href: "/admin/users", label: "Utilisateurs", icon: Users },
        { href: "/admin/messages", label: "Messages", icon: MessageSquare },
        { href: "/admin/bookings", label: "Réservations", icon: Calendar },
        { href: "/admin/availability", label: "Horaires et fermetures", icon: Clock },
        { href: "/admin/payments", label: "Paiements", icon: CreditCard },
        { href: "/admin/charts", label: "Statistiques", icon: ChartColumn },
    ]

    const getRoleIcon = () => {
        if (isAdmin()) return <Crown className="h-3 w-3 text-yellow-400" />
        if (isModerator()) return <UserCheck className="h-3 w-3 text-blue-400" />
        return null
    }

    const getRoleBadgeColor = () => {
        if (isAdmin()) return "bg-yellow-400/20 text-yellow-400 border-yellow-400/30"
        if (isModerator()) return "bg-blue-400/20 text-blue-400 border-blue-400/30"
        return "bg-gray-400/20 text-gray-400 border-gray-400/30"
    }

    return (
        <nav className="bg-black/95 backdrop-blur-sm border-b border-gray-800 sticky top-0 z-50">
            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div className="flex justify-between items-center h-16">
                    <Link href="/" className="flex items-center space-x-2">
                        <Image src="/cmp_records_logo.jpg" alt="CMP Records" width={40} height={40} className="h-10 w-auto" />
                        <span className="text-white font-bold text-xl hidden sm:block">CMP Records</span>
                    </Link>

                    {/* Desktop Navigation */}
                    <div className="hidden md:flex items-center space-x-8">
                        {navLinks.map((link) => (
                            <Link
                                key={link.href}
                                href={link.href}
                                className="text-gray-300 hover:text-yellow-400 transition-colors duration-200 flex items-center space-x-1"
                            >
                                <link.icon className="h-4 w-4" />
                                <span>{link.label}</span>
                            </Link>
                        ))}
                    </div>

                    {/* Desktop Auth Section */}
                    <div className="hidden md:flex items-center space-x-4">
                        {isLoading ? (
                            <div className="flex items-center space-x-2 text-gray-400">
                                <Loader2 className="h-4 w-4 animate-spin" />
                                <span className="text-sm">Chargement...</span>
                            </div>
                        ) : isAuthenticated && user ? (
                            <div className="flex items-center space-x-4">
                                {/* Admin Link - visible seulement si admin ou modérateur */}
                                {(isAdmin() || isModerator()) && (
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button
                                                variant="ghost"
                                                className="text-gray-300 hover:text-yellow-400 transition-colors font-medium flex items-center"
                                            >
                                                Admin
                                                <ChevronDown className="ml-1 h-4 w-4"/>
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent className="w-56 bg-gray-800 border-gray-700" align="end">
                                            <DropdownMenuLabel className="text-gray-300">Administration</DropdownMenuLabel>
                                            <DropdownMenuSeparator className="bg-gray-700"/>

                                            <DropdownMenuItem
                                                className="text-gray-300 hover:bg-gray-700 hover:text-yellow-400 focus:bg-gray-700 focus:text-yellow-400">
                                                <Link href="/admin/users" className="flex items-center w-full">
                                                    <Users className="mr-2 h-4 w-4"/>
                                                    Utilisateurs
                                                </Link>
                                            </DropdownMenuItem>

                                            <DropdownMenuItem
                                                className="text-gray-300 hover:bg-gray-700 hover:text-yellow-400 focus:bg-gray-700 focus:text-yellow-400">
                                                <Link href="/admin/messages" className="flex items-center w-full">
                                                    <MessageSquare className="mr-2 h-4 w-4"/>
                                                    Messages
                                                </Link>
                                            </DropdownMenuItem>

                                            <DropdownMenuItem
                                                className="text-gray-300 hover:bg-gray-700 hover:text-yellow-400 focus:bg-gray-700 focus:text-yellow-400">
                                                <Link href="/admin/bookings" className="flex items-center w-full">
                                                    <Calendar className="mr-2 h-4 w-4"/>
                                                    Réservations
                                                </Link>
                                            </DropdownMenuItem>

                                            <DropdownMenuItem
                                                className="text-gray-300 hover:bg-gray-700 hover:text-yellow-400 focus:bg-gray-700 focus:text-yellow-400">
                                                <Link href="/admin/availability" className="flex items-center w-full">
                                                    <Clock className="mr-2 h-4 w-4"/>
                                                    Horaires et fermetures
                                                </Link>
                                            </DropdownMenuItem>

                                            <DropdownMenuItem
                                                className="text-gray-300 hover:bg-gray-700 hover:text-yellow-400 focus:bg-gray-700 focus:text-yellow-400">
                                                <Link href="/admin/payments" className="flex items-center w-full">
                                                    <CreditCard className="mr-2 h-4 w-4"/>
                                                    Paiements
                                                </Link>
                                            </DropdownMenuItem>

                                            <DropdownMenuItem
                                                className="text-gray-300 hover:bg-gray-700 hover:text-yellow-400 focus:bg-gray-700 focus:text-yellow-400">
                                                <Link href="/admin/charts" className="flex items-center w-full">
                                                    <ChartColumn className="mr-2 h-4 w-4"/>
                                                    Statistiques
                                                </Link>
                                            </DropdownMenuItem>
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                )}

                                {/* User Dropdown */}
                                <DropdownMenu>
                                    <DropdownMenuTrigger asChild>
                                        <Button
                                            variant="ghost"
                                            className="text-white hover:text-yellow-400 hover:bg-gray-800 flex items-center space-x-2"
                                        >
                                            <User className="h-4 w-4" />
                                            <div className="flex flex-col items-start">
                                                <span className="max-w-32 truncate text-sm">{getDisplayName()}</span>
                                            </div>
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent className="w-56 bg-gray-900 border-gray-700">
                                        <DropdownMenuLabel className="text-gray-300">
                                            <div className="flex flex-col">
                                                <span>{getDisplayName()}</span>
                                                <span className="text-xs text-gray-400 font-normal">{user.email}</span>
                                            </div>
                                        </DropdownMenuLabel>
                                        <DropdownMenuSeparator className="bg-gray-700" />
                                        <DropdownMenuItem asChild>
                                            <Link
                                                href="/profile"
                                                className="text-gray-300 hover:text-white hover:bg-gray-800 cursor-pointer flex items-center"
                                            >
                                                <User className="mr-2 h-4 w-4" />
                                                Mon profil
                                            </Link>
                                        </DropdownMenuItem>
                                        <DropdownMenuItem asChild>
                                            <Link
                                                href="/booking"
                                                className="text-gray-300 hover:text-white hover:bg-gray-800 cursor-pointer flex items-center"
                                            >
                                                <Calendar className="mr-2 h-4 w-4" />
                                                Mes réservations
                                            </Link>
                                        </DropdownMenuItem>
                                        <DropdownMenuItem asChild>
                                            <Link
                                                href="/profile?tab=settings"
                                                className="text-gray-300 hover:text-white hover:bg-gray-800 cursor-pointer flex items-center"
                                            >
                                                <Settings className="mr-2 h-4 w-4" />
                                                Paramètres
                                            </Link>
                                        </DropdownMenuItem>
                                        <DropdownMenuSeparator className="bg-gray-700" />
                                        <DropdownMenuItem
                                            onClick={handleLogout}
                                            className="text-red-400 hover:text-red-300 hover:bg-gray-800 cursor-pointer"
                                        >
                                            <LogOut className="mr-2 h-4 w-4" />
                                            Se déconnecter
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </div>
                        ) : (
                            <div className="flex items-center space-x-3">
                                <Button asChild variant="ghost" className="text-white hover:text-yellow-400 hover:bg-gray-800">
                                    <Link href="/login">Connexion</Link>
                                </Button>
                                <Button asChild className="bg-yellow-400 text-black hover:bg-yellow-500">
                                    <Link href="/register">S&apos;inscrire</Link>
                                </Button>
                            </div>
                        )}
                    </div>

                    {/* Mobile Menu Button */}
                    <div className="md:hidden">
                        <Sheet open={isMobileMenuOpen} onOpenChange={setIsMobileMenuOpen}>
                            <SheetTrigger asChild>
                                <Button variant="ghost" size="icon" className="text-white hover:text-yellow-400 hover:bg-gray-800">
                                    <Menu className="h-6 w-6" />
                                </Button>
                            </SheetTrigger>
                            <SheetContent side="right" className="w-80 bg-gray-900 border-gray-700 text-white">
                                <div className="flex flex-col h-full">
                                    {/* Mobile Logo */}
                                    <div className="flex items-center space-x-2 pb-6 border-b border-gray-700">
                                        <Image src="/cmp_records_logo.jpg" alt="CMP Records" width={32} height={32} className="h-8 w-auto" />
                                        <span className="text-white font-bold text-lg">CMP Records</span>
                                    </div>

                                    {/* Mobile Navigation */}
                                    <div className="flex-1 py-6">
                                        <div className="space-y-4">
                                            {navLinks.map((link) => (
                                                <Link
                                                    key={link.href}
                                                    href={link.href}
                                                    onClick={closeMobileMenu}
                                                    className="flex items-center space-x-3 text-gray-300 hover:text-yellow-400 transition-colors duration-200 p-2 rounded-lg hover:bg-gray-800"
                                                >
                                                    <link.icon className="h-5 w-5" />
                                                    <span>{link.label}</span>
                                                </Link>
                                            ))}

                                            {/* Liens admin pour mobile - visibles seulement si admin ou modérateur */}
                                            {isAuthenticated && (isAdmin() || isModerator()) && (
                                                <div className="pt-4 border-t border-gray-700 space-y-1">
                                                    <div className="flex items-center space-x-2 px-2 pb-1 text-sm font-medium text-gray-400">
                                                        <Shield className="h-4 w-4" />
                                                        <span>Administration</span>
                                                        {getRoleIcon()}
                                                    </div>
                                                    {adminLinks.map((link) => (
                                                        <Link
                                                            key={link.href}
                                                            href={link.href}
                                                            onClick={closeMobileMenu}
                                                            className="flex items-center space-x-3 text-gray-300 hover:text-yellow-400 transition-colors duration-200 p-2 rounded-lg hover:bg-gray-800"
                                                        >
                                                            <link.icon className="h-5 w-5" />
                                                            <span>{link.label}</span>
                                                        </Link>
                                                    ))}
                                                </div>
                                            )}
                                        </div>
                                    </div>

                                    {/* Mobile Auth Section */}
                                    <div className="border-t border-gray-700 pt-6">
                                        {isLoading ? (
                                            <div className="flex items-center justify-center space-x-2 text-gray-400 p-4">
                                                <Loader2 className="h-4 w-4 animate-spin" />
                                                <span>Chargement...</span>
                                            </div>
                                        ) : isAuthenticated && user ? (
                                            <div className="space-y-4">
                                                {/* User Info */}
                                                <div className="flex items-center space-x-3 p-3 bg-gray-800 rounded-lg">
                                                    <User className="h-8 w-8 text-yellow-400" />
                                                    <div className="flex-1">
                                                        <p className="text-white font-medium">{getDisplayName()}</p>
                                                        <p className="text-gray-400 text-sm truncate">{user.email}</p>
                                                        <div className="flex items-center justify-between mt-1">
                                                            <Badge variant="secondary" className={`text-xs ${getRoleBadgeColor()}`}>
                                                                {getRoleDisplayName()}
                                                            </Badge>
                                                            <div className="flex items-center space-x-2">
                                                                <span className="text-xs text-gray-500">ID: {user.id}</span>
                                                                {user.cellPhone && <span className="text-xs text-gray-500">{user.cellPhone}</span>}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                {/* User Menu Items */}
                                                <div className="space-y-2">
                                                    <Link
                                                        href="/profile"
                                                        onClick={closeMobileMenu}
                                                        className="flex items-center space-x-3 text-gray-300 hover:text-white p-2 rounded-lg hover:bg-gray-800 transition-colors"
                                                    >
                                                        <User className="h-5 w-5" />
                                                        <span>Mon profil</span>
                                                    </Link>
                                                    <Link
                                                        href="/booking"
                                                        onClick={closeMobileMenu}
                                                        className="flex items-center space-x-3 text-gray-300 hover:text-white p-2 rounded-lg hover:bg-gray-800 transition-colors"
                                                    >
                                                        <Calendar className="h-5 w-5" />
                                                        <span>Mes réservations</span>
                                                    </Link>
                                                    <Link
                                                        href="/profile?tab=settings"
                                                        onClick={closeMobileMenu}
                                                        className="flex items-center space-x-3 text-gray-300 hover:text-white p-2 rounded-lg hover:bg-gray-800 transition-colors"
                                                    >
                                                        <Settings className="h-5 w-5" />
                                                        <span>Paramètres</span>
                                                    </Link>
                                                </div>

                                                {/* Logout Button */}
                                                <Button
                                                    onClick={handleLogout}
                                                    variant="ghost"
                                                    className="w-full justify-start text-red-400 hover:text-red-300 hover:bg-gray-800"
                                                >
                                                    <LogOut className="mr-2 h-5 w-5" />
                                                    Se déconnecter
                                                </Button>
                                            </div>
                                        ) : (
                                            <div className="space-y-3">
                                                <Button
                                                    asChild
                                                    variant="ghost"
                                                    className="w-full text-white hover:text-yellow-400 hover:bg-gray-800"
                                                    onClick={closeMobileMenu}
                                                >
                                                    <Link href="/login">Connexion</Link>
                                                </Button>
                                                <Button
                                                    asChild
                                                    className="w-full bg-yellow-400 text-black hover:bg-yellow-500"
                                                    onClick={closeMobileMenu}
                                                >
                                                    <Link href="/register">S&apos;inscrire</Link>
                                                </Button>
                                            </div>
                                        )}
                                    </div>
                                </div>
                            </SheetContent>
                        </Sheet>
                    </div>
                </div>
            </div>
        </nav>
    )
}

// Next.js exige un export par défaut pour tout page.tsx (fichier rangé à tort comme une route).
export default DynamicNavbar
