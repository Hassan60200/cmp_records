"use client"

import { useState } from "react"
import Image from "next/image"
import Link from "next/link"
import { Button } from "@/components/ui/button"
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu"
import { Menu, X, User, Settings, LogOut, Calendar, MessageSquare, Users, CreditCard, ChevronDown } from "lucide-react"
import { useAuth } from "@/hooks/useAuth"

export default function DynamicNavbar() {
    const [isMenuOpen, setIsMenuOpen] = useState(false)
    const { isAuthenticated, user, isLoading, logout } = useAuth()

    const toggleMenu = () => setIsMenuOpen(!isMenuOpen)

    const handleLogout = () => {
        logout()
        setIsMenuOpen(false)
    }

    // Skeleton pendant le chargement
    if (isLoading) {
        return (
            <nav className="border-b border-gray-800 bg-black/95 backdrop-blur-sm sticky top-0 z-50">
                <div className="container mx-auto px-4">
                    <div className="flex items-center justify-between h-16">
                        <Link href="/" className="flex items-center space-x-2">
                            <Image src="/images/cmp-logo.jpg" alt="CMP Records" width={120} height={40} className="h-10 w-auto" />
                        </Link>
                        <div className="flex items-center space-x-4">
                            <div className="w-20 h-8 bg-gray-700 rounded animate-pulse"></div>
                            <div className="w-20 h-8 bg-gray-700 rounded animate-pulse"></div>
                        </div>
                    </div>
                </div>
            </nav>
        )
    }

    return (
        <nav className="border-b border-gray-800 bg-black/95 backdrop-blur-sm sticky top-0 z-50">
            <div className="container mx-auto px-4">
                <div className="flex items-center justify-between h-16">
                    <Link href="/" className="flex items-center space-x-2">
                        <Image  src="/cmp_records_logo.jpg" alt="CMP Records" width={120} height={40} className="h-10 w-auto" />
                        CMP RECORDS
                    </Link>

                    {/* Desktop Navigation */}
                    <div className="hidden md:flex items-center space-x-8">
                        <Link href="/" className="text-white hover:text-yellow-400 transition-colors font-medium">
                            Accueil
                        </Link>
                        <Link href="/booking" className="text-gray-300 hover:text-yellow-400 transition-colors font-medium">
                            Réservation
                        </Link>
                        <Link href="/contact" className="text-gray-300 hover:text-yellow-400 transition-colors font-medium">
                            Contact
                        </Link>

                        {/* Admin Dropdown - visible seulement si connecté */}
                        {isAuthenticated && (
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button
                                        variant="ghost"
                                        className="text-gray-300 hover:text-yellow-400 transition-colors font-medium flex items-center"
                                    >
                                        Admin
                                        <ChevronDown className="ml-1 h-4 w-4" />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent className="w-56 bg-gray-800 border-gray-700" align="end">
                                    <DropdownMenuLabel className="text-gray-300">Administration</DropdownMenuLabel>
                                    <DropdownMenuSeparator className="bg-gray-700" />
                                    <DropdownMenuItem className="text-gray-300 hover:bg-gray-700 hover:text-yellow-400 focus:bg-gray-700 focus:text-yellow-400">
                                        <Link href="/admin/users" className="flex items-center w-full">
                                            <Users className="mr-2 h-4 w-4" />
                                            Utilisateurs
                                        </Link>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem className="text-gray-300 hover:bg-gray-700 hover:text-yellow-400 focus:bg-gray-700 focus:text-yellow-400">
                                        <Link href="/admin/messages" className="flex items-center w-full">
                                            <MessageSquare className="mr-2 h-4 w-4" />
                                            Messages
                                        </Link>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem className="text-gray-300 hover:bg-gray-700 hover:text-yellow-400 focus:bg-gray-700 focus:text-yellow-400">
                                        <Link href="/admin/bookings" className="flex items-center w-full">
                                            <Calendar className="mr-2 h-4 w-4" />
                                            Réservations
                                        </Link>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem className="text-gray-300 hover:bg-gray-700 hover:text-yellow-400 focus:bg-gray-700 focus:text-yellow-400">
                                        <Link href="/admin/payments" className="flex items-center w-full">
                                            <CreditCard className="mr-2 h-4 w-4" />
                                            Paiements
                                        </Link>
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        )}
                    </div>

                    {/* Desktop Auth Section */}
                    <div className="hidden md:flex items-center space-x-4">
                        {isAuthenticated ? (
                            // Utilisateur connecté
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button
                                        variant="ghost"
                                        className="flex items-center space-x-2 text-gray-300 hover:text-yellow-400 transition-colors"
                                    >
                                        <div className="w-8 h-8 bg-yellow-400/20 rounded-full flex items-center justify-center">
                                            <User className="h-4 w-4 text-yellow-400" />
                                        </div>
                                        <span className="font-medium">{user?.email}</span>
                                        <ChevronDown className="h-4 w-4" />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent className="w-56 bg-gray-800 border-gray-700" align="end">
                                    <DropdownMenuLabel className="text-gray-300">Mon compte</DropdownMenuLabel>
                                    <DropdownMenuSeparator className="bg-gray-700" />
                                    <DropdownMenuItem className="text-gray-300 hover:bg-gray-700 hover:text-yellow-400 focus:bg-gray-700 focus:text-yellow-400">
                                        <Link href="/profile" className="flex items-center w-full">
                                            <User className="mr-2 h-4 w-4" />
                                            Mon profil
                                        </Link>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem className="text-gray-300 hover:bg-gray-700 hover:text-yellow-400 focus:bg-gray-700 focus:text-yellow-400">
                                        <Link href="/profile?tab=bookings" className="flex items-center w-full">
                                            <Calendar className="mr-2 h-4 w-4" />
                                            Mes réservations
                                        </Link>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem className="text-gray-300 hover:bg-gray-700 hover:text-yellow-400 focus:bg-gray-700 focus:text-yellow-400">
                                        <Link href="/profile?tab=preferences" className="flex items-center w-full">
                                            <Settings className="mr-2 h-4 w-4" />
                                            Paramètres
                                        </Link>
                                    </DropdownMenuItem>
                                    <DropdownMenuSeparator className="bg-gray-700" />
                                    <DropdownMenuItem
                                        className="text-red-400 hover:bg-gray-700 hover:text-red-300 focus:bg-gray-700 focus:text-red-300 cursor-pointer"
                                        onClick={handleLogout}
                                    >
                                        <LogOut className="mr-2 h-4 w-4" />
                                        Déconnexion
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        ) : (
                            // Utilisateur non connecté
                            <>
                                <Link href="/login">
                                    <Button
                                        variant="outline"
                                        className="border-yellow-400 text-yellow-400 hover:bg-yellow-400 hover:text-black bg-transparent"
                                    >
                                        Connexion
                                    </Button>
                                </Link>
                                <Link href="/register">
                                    <Button className="bg-yellow-400 text-black hover:bg-yellow-500">S'inscrire</Button>
                                </Link>
                            </>
                        )}
                    </div>

                    {/* Mobile Menu Button */}
                    <button onClick={toggleMenu} className="md:hidden text-white hover:text-yellow-400 transition-colors">
                        {isMenuOpen ? <X className="h-6 w-6" /> : <Menu className="h-6 w-6" />}
                    </button>
                </div>

                {/* Mobile Menu */}
                {isMenuOpen && (
                    <div className="md:hidden py-4 border-t border-gray-800">
                        <div className="flex flex-col space-y-4">
                            <Link
                                href="/"
                                className="text-white hover:text-yellow-400 transition-colors font-medium"
                                onClick={toggleMenu}
                            >
                                Accueil
                            </Link>
                            <Link
                                href="/booking"
                                className="text-gray-300 hover:text-yellow-400 transition-colors font-medium"
                                onClick={toggleMenu}
                            >
                                Réservation
                            </Link>
                            <Link
                                href="/contact"
                                className="text-gray-300 hover:text-yellow-400 transition-colors font-medium"
                                onClick={toggleMenu}
                            >
                                Contact
                            </Link>

                            {/* Mobile Admin Section */}
                            {isAuthenticated && (
                                <div className="border-t border-gray-800 pt-4">
                                    <div className="text-gray-400 text-sm font-medium mb-2">Administration</div>
                                    <div className="flex flex-col space-y-2 ml-4">
                                        <Link
                                            href="/admin/users"
                                            className="text-gray-300 hover:text-yellow-400 transition-colors flex items-center py-1"
                                            onClick={toggleMenu}
                                        >
                                            <Users className="mr-2 h-4 w-4" />
                                            Utilisateurs
                                        </Link>
                                        <Link
                                            href="/admin/messages"
                                            className="text-gray-300 hover:text-yellow-400 transition-colors flex items-center py-1"
                                            onClick={toggleMenu}
                                        >
                                            <MessageSquare className="mr-2 h-4 w-4" />
                                            Messages
                                        </Link>
                                        <Link
                                            href="/admin/bookings"
                                            className="text-gray-300 hover:text-yellow-400 transition-colors flex items-center py-1"
                                            onClick={toggleMenu}
                                        >
                                            <Calendar className="mr-2 h-4 w-4" />
                                            Réservations
                                        </Link>
                                        <Link
                                            href="/admin/payments"
                                            className="text-gray-300 hover:text-yellow-400 transition-colors flex items-center py-1"
                                            onClick={toggleMenu}
                                        >
                                            <CreditCard className="mr-2 h-4 w-4" />
                                            Paiements
                                        </Link>
                                    </div>
                                </div>
                            )}

                            {/* Mobile Auth Section */}
                            <div className="border-t border-gray-800 pt-4 flex flex-col space-y-2">
                                {isAuthenticated ? (
                                    <>
                                        <div className="flex items-center space-x-2 px-4 py-2 text-gray-300">
                                            <div className="w-8 h-8 bg-yellow-400/20 rounded-full flex items-center justify-center">
                                                <User className="h-4 w-4 text-yellow-400" />
                                            </div>
                                            <span className="font-medium">{user?.email}</span>
                                        </div>
                                        <Link
                                            href="/profile"
                                            className="text-gray-300 hover:text-yellow-400 transition-colors font-medium px-4 py-2"
                                            onClick={toggleMenu}
                                        >
                                            Mon profil
                                        </Link>
                                        <Link
                                            href="/profile?tab=bookings"
                                            className="text-gray-300 hover:text-yellow-400 transition-colors font-medium px-4 py-2"
                                            onClick={toggleMenu}
                                        >
                                            Mes réservations
                                        </Link>
                                        <button
                                            onClick={handleLogout}
                                            className="text-red-400 hover:text-red-300 transition-colors font-medium px-4 py-2 text-left"
                                        >
                                            Déconnexion
                                        </button>
                                    </>
                                ) : (
                                    <>
                                        <Link
                                            href="/login"
                                            className="text-gray-300 hover:text-yellow-400 transition-colors font-medium px-4 py-2"
                                            onClick={toggleMenu}
                                        >
                                            Connexion
                                        </Link>
                                        <Link
                                            href="/register"
                                            className="text-gray-300 hover:text-yellow-400 transition-colors font-medium px-4 py-2"
                                            onClick={toggleMenu}
                                        >
                                            S'inscrire
                                        </Link>
                                    </>
                                )}
                            </div>
                        </div>
                    </div>
                )}
            </div>
        </nav>
    )
}
