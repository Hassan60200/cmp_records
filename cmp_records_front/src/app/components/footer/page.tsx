import Link from "next/link";

export default function Footer() {
    return (
        <footer className="bg-black border-t border-gray-800 py-12 px-4">
            <div className="container mx-auto">
                <div className="grid md:grid-cols-4 gap-8">
                    <div>
                        <div className="text-yellow-400 text-xl font-bold mb-4">CMP Records</div>
                        <p className="text-gray-400">
                            Votre studio de rap professionnel pour des productions de qualité exceptionnelle.
                        </p>
                    </div>

                    <div>
                        <h3 className="font-semibold text-white mb-4">Services</h3>
                        <ul className="space-y-2 text-gray-400">
                            <li>Enregistrement</li>
                            <li>Mixage & Mastering</li>
                            <li>Production</li>
                            <li>Coaching vocal</li>
                        </ul>
                    </div>

                    <div>
                        <h3 className="font-semibold text-white mb-4">Liens rapides</h3>
                        <ul className="space-y-2 text-gray-400">
                            <li>
                                <Link href="/booking" className="hover:text-yellow-400 transition-colors">
                                    Réservation
                                </Link>
                            </li>
                            <li>
                                <Link href="/contact" className="hover:text-yellow-400 transition-colors">
                                    Contact
                                </Link>
                            </li>
                            <li>
                                <Link href="/login" className="hover:text-yellow-400 transition-colors">
                                    Connexion
                                </Link>
                            </li>
                            <li>
                                <Link href="/register" className="hover:text-yellow-400 transition-colors">
                                    S&apos;inscrire
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <h3 className="font-semibold text-white mb-4">Contact</h3>
                        <div className="space-y-2 text-gray-400">
                            <div>+33 1 23 45 67 89</div>
                            <div>contact@cmprecords.fr</div>
                            <div>Paris, France</div>
                        </div>
                    </div>
                </div>

                <div className="border-t border-gray-800 mt-8 pt-8 text-center text-gray-400">
                    <p>&copy; 2025 CMP Records. Tous droits réservés.</p>
                </div>
            </div>
        </footer>
    )
}