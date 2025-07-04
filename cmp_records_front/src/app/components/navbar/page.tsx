import Link from "next/link";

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
                    <Link href="/admin" className="text-gray-300 hover:text-yellow-400 transition-colors">
                        Admin
                    </Link>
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
