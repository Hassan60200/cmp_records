"use client"

import {useState} from "react"
import Link from "next/link"
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu"
import {Button} from "@/components/ui/button"
import {ChevronDown, Users, MessageSquare, Calendar, CreditCard, Menu, X} from "lucide-react"

export default function NavBar() {
    const [isMenuOpen, setIsMenuOpen] = useState(false)

    const toggleMenu = () => setIsMenuOpen(!isMenuOpen)

    return (
        <nav className="border-b border-gray-800 bg-black/95 backdrop-blur-sm sticky top-0 z-50">
            <div className="container mx-auto px-4">
                <div className="flex items-center justify-between h-16">
                    {/* Logo */}
                    <div className="text-yellow-400 text-xl font-bold">
                        <Link href="/" className="text-yellow-400 hover:text-yellow-300 transition-colors">
                            CMP Records
                        </Link>
                    </div>

                    {/* Desktop Navigation */}
                    <div className="hidden md:flex items-center space-x-6">
                        <Link href="/booking" className="text-gray-300 hover:text-yellow-400 transition-colors">
                            Réservation
                        </Link>
                        <Link href="/contact" className="text-gray-300 hover:text-yellow-400 transition-colors">
                            Contact
                        </Link>

                        {/* Admin Dropdown */}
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
                                    <Link href="/admin/payments" className="flex items-center w-full">
                                        <CreditCard className="mr-2 h-4 w-4"/>
                                        Paiements
                                    </Link>
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>

                    {/* Desktop Auth Links */}
                    <div className="hidden md:flex items-center space-x-6">
                        <Link href="/profile"
                              className="text-gray-300 hover:text-yellow-400 transition-colors font-medium px-4 py-2">
                            Mon profil
                        </Link>
                        <Link href="/login" className="text-gray-300 hover:text-yellow-400 transition-colors">
                            Connexion
                        </Link>
                        <Link href="/register" className="text-gray-300 hover:text-yellow-400 transition-colors">
                            Inscription
                        </Link>
                    </div>

                    {/* Mobile Menu Button */}
                    <button
                        onClick={toggleMenu}
                        className="md:hidden text-white hover:text-yellow-400 transition-colors p-2"
                        aria-label="Toggle menu"
                    >
                        {isMenuOpen ? <X className="h-6 w-6"/> : <Menu className="h-6 w-6"/>}
                    </button>
                </div>

                {/* Mobile Menu */}
                {isMenuOpen && (
                    <div className="md:hidden py-4 border-t border-gray-800 bg-black/95 backdrop-blur-sm">
                        <div className="flex flex-col space-y-4">
                            {/* Navigation Links */}
                            <Link
                                href="/booking"
                                className="text-gray-300 hover:text-yellow-400 transition-colors font-medium px-4 py-2"
                                onClick={toggleMenu}
                            >
                                Réservation
                            </Link>
                            <Link
                                href="/contact"
                                className="text-gray-300 hover:text-yellow-400 transition-colors font-medium px-4 py-2"
                                onClick={toggleMenu}
                            >
                                Contact
                            </Link>

                            {/* Admin Section */}
                            <div className="px-4 py-2">
                                <div className="text-gray-400 text-sm font-medium mb-2">Administration</div>
                                <div className="flex flex-col space-y-2 ml-4">
                                    <Link
                                        href="/admin/users"
                                        className="text-gray-300 hover:text-yellow-400 transition-colors flex items-center py-1"
                                        onClick={toggleMenu}
                                    >
                                        <Users className="mr-2 h-4 w-4"/>
                                        Utilisateurs
                                    </Link>
                                    <Link
                                        href="/admin/messages"
                                        className="text-gray-300 hover:text-yellow-400 transition-colors flex items-center py-1"
                                        onClick={toggleMenu}
                                    >
                                        <MessageSquare className="mr-2 h-4 w-4"/>
                                        Messages
                                    </Link>
                                    <Link
                                        href="/admin/bookings"
                                        className="text-gray-300 hover:text-yellow-400 transition-colors flex items-center py-1"
                                        onClick={toggleMenu}
                                    >
                                        <Calendar className="mr-2 h-4 w-4"/>
                                        Réservations
                                    </Link>
                                    <Link
                                        href="/admin/payments"
                                        className="text-gray-300 hover:text-yellow-400 transition-colors flex items-center py-1"
                                        onClick={toggleMenu}
                                    >
                                        <CreditCard className="mr-2 h-4 w-4"/>
                                        Paiements
                                    </Link>
                                </div>
                            </div>
                            <div className="border-t border-gray-800 pt-4 flex flex-col space-y-2">
                                <Link href="/profile"
                                      className="text-gray-300 hover:text-yellow-400 transition-colors font-medium px-4 py-2">
                                    Mon profil
                                </Link>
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
                                    Inscription
                                </Link>
                            </div>
                        </div>
                    </div>
                )}
            </div>
        </nav>
    )
}
