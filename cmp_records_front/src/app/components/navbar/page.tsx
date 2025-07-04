import Link from "next/link";
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu"
import {Button} from "@/components/ui/button";
import { ChevronDown, Users, MessageSquare, Calendar, CreditCard, Settings, LogOut } from "lucide-react"

export default function NavBar() {
    return (
        <nav className="border-b border-gray-800 bg-black/95 backdrop-blur-sm sticky top-0 z-50">
            <div className="container mx-auto flex items-center justify-between h-16">
                <div className="text-yellow-400 text-xl font-bold">CMP Records</div>
                <div className="hidden md:flex items-center space-x-6">
                    <Link href="/booking" className="text-gray-300 hover:text-yellow-400 transition-colors">
                        Réservation
                    </Link>
                    <Link href="/contact" className="text-gray-300 hover:text-yellow-400 transition-colors">
                        Contact
                    </Link>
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

                            <DropdownMenuSeparator className="bg-gray-700" />

                            {/*<DropdownMenuItem className="text-gray-300 hover:bg-gray-700 hover:text-yellow-400 focus:bg-gray-700 focus:text-yellow-400">*/}
                            {/*    <Link href="/admin/settings" className="flex items-center w-full">*/}
                            {/*        <Settings className="mr-2 h-4 w-4" />*/}
                            {/*        Paramètres*/}
                            {/*    </Link>*/}
                            {/*</DropdownMenuItem>*/}

                            {/*<DropdownMenuItem className="text-red-400 hover:bg-gray-700 hover:text-red-300 focus:bg-gray-700 focus:text-red-300">*/}
                            {/*    <LogOut className="mr-2 h-4 w-4" />*/}
                            {/*    Déconnexion*/}
                            {/*</DropdownMenuItem>*/}
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
                <div className="hidden md:flex items-center space-x-6">
                    <Link href="/login" className="text-gray-300 hover:text-yellow-400 transition-colors">
                        Connexion
                    </Link>
                    <Link href="/register" className="text-gray-300 hover:text-yellow-400 transition-colors">
                        Inscription
                    </Link>
                </div>
            </div>
        </nav>    );
}
