import Link from "next/link";
import Image from 'next/image';

export default function NavBar() {
    return (
        <div className="mt-6 bg-dark-900">
            <nav className="">
                <div className="flex items-center justify-between h-16">
                    <div className="flex-shrink-0">
                        <Link href="/" className="flex items-center">
                            <Image
                                src="/cpm_records_logo.jpg"
                                alt="Logo de l'entreprise"
                                width={48}
                                height={48}
                                className="mx-auto h-12 w-auto"
                            />
                        </Link>
                    </div>

                    <div className="hidden sm:flex space-x-6">
                        <Link href="/" className="text-white text-base font-medium hover:text-yellow-400 transition">
                            Accueil
                        </Link>
                        <Link href="/admin/charts" className="text-white text-base font-medium hover:text-yellow-400 transition">
                            Graphiques
                        </Link>
                        <Link href="/booking" className="text-white text-base font-medium hover:text-yellow-400 transition">
                            Réservation
                        </Link>
                        <Link href="/contact" className="text-white text-base font-medium hover:text-yellow-400 transition">
                            Contact
                        </Link>
                    </div>

                    <div className="hidden sm:flex space-x-4">
                        <Link href="/register" className="text-gray-300 hover:text-white px-3 py-2 rounded-md text-base font-medium">
                            Inscription
                        </Link>
                        <Link href="/login" className="text-gray-300 hover:text-white px-3 py-2 rounded-md text-base font-medium">
                            Connexion
                        </Link>
                    </div>
                </div>
            </nav>
        </div>
    );
}
