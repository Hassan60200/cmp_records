import Link from "next/link";

// Pages légales (src/app/{mentions-legales,confidentialite,cgv})
const legalLinkClass =
    "rounded-sm hover:text-yellow-400 transition-colors outline-none focus-visible:ring-2 focus-visible:ring-yellow-400 focus-visible:ring-offset-2 focus-visible:ring-offset-black"

export function Footer() {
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

                <div className="border-t border-gray-800 mt-8 pt-8 flex flex-col items-center gap-4 text-gray-400 md:flex-row md:justify-between">
                    <p>&copy; 2025 CMP Records. Tous droits réservés.</p>
                    <nav aria-label="Informations légales">
                        <ul className="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm">
                            <li>
                                <Link href="/mentions-legales" className={legalLinkClass}>
                                    Mentions légales
                                </Link>
                            </li>
                            <li>
                                <Link href="/confidentialite" className={legalLinkClass}>
                                    Politique de confidentialité
                                </Link>
                            </li>
                            <li>
                                <Link href="/cgv" className={legalLinkClass}>
                                    Conditions générales de vente
                                </Link>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>
        </footer>
    )
}