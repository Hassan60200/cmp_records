import Link from "next/link"

export default function HomePage() {
    return (
        <div className="min-h-screen bg-black text-white">
            {/* Hero Section */}
            <section className="py-20 px-4 text-center">
                <div className="container mx-auto">
                    <div className="mb-6 inline-block bg-yellow-400/20 text-yellow-400 border border-yellow-400/30 px-3 py-1 rounded-full text-sm">
                        Studio Professionnel
                    </div>
                    <h1 className="text-5xl md:text-7xl font-bold mb-6 bg-gradient-to-r from-white via-yellow-400 to-white bg-clip-text text-transparent">
                        CMP RECORDS
                    </h1>
                    <p className="text-xl text-gray-300 mb-8 max-w-3xl mx-auto">
                        Votre studio de rap professionnel. Enregistrement, mixage, mastering et production musicale de haute
                        qualité.
                    </p>
                    <div className="flex flex-col sm:flex-row gap-4 justify-center">
                        <Link href="/booking">
                            <button className="bg-yellow-400 text-black px-8 py-3 rounded-lg font-semibold hover:bg-yellow-500 transition-colors">
                                Réserver une session
                            </button>
                        </Link>
                    </div>
                </div>
            </section>

            {/* Services Section */}
            <section className="py-20 px-4 bg-gray-900/50">
                <div className="container mx-auto">
                    <div className="text-center mb-16">
                        <h2 className="text-4xl font-bold mb-4 text-white">Nos Services</h2>
                        <p className="text-gray-400 text-lg">Des services complets pour donner vie à votre vision artistique</p>
                    </div>

                    <div className="grid md:grid-cols-3 gap-8">
                        <ServiceCard
                            title="Enregistrement"
                            description="Studio d'enregistrement professionnel avec équipement haut de gamme"
                            features={["Cabines acoustiques isolées", "Microphones de studio", "Enregistrement multipiste"]}
                        />
                        <ServiceCard
                            title="Mixage & Mastering"
                            description="Mixage professionnel et mastering pour un son radio-ready"
                            features={["Mixage professionnel", "Mastering audio", "Correction et amélioration"]}
                        />
                        <ServiceCard
                            title="Production"
                            description="Création d'instrumentales et production musicale complète"
                            features={["Beats sur mesure", "Arrangements musicaux", "Production complète"]}
                        />
                    </div>
                </div>
            </section>

            {/* Stats Section */}
            <section className="py-16 px-4 bg-black">
                <div className="container mx-auto">
                    <div className="grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
                        <div className="group">
                            <div className="text-4xl font-bold text-yellow-400 mb-2 group-hover:scale-110 transition-transform">
                                500+
                            </div>
                            <div className="text-gray-400">Projets réalisés</div>
                        </div>
                        <div className="group">
                            <div className="text-4xl font-bold text-yellow-400 mb-2 group-hover:scale-110 transition-transform">
                                50+
                            </div>
                            <div className="text-gray-400">Artistes accompagnés</div>
                        </div>
                        <div className="group">
                            <div className="text-4xl font-bold text-yellow-400 mb-2 group-hover:scale-110 transition-transform">
                                24/7
                            </div>
                            <div className="text-gray-400">Support disponible</div>
                        </div>
                        <div className="group">
                            <div className="text-4xl font-bold text-yellow-400 mb-2 group-hover:scale-110 transition-transform">
                                5★
                            </div>
                            <div className="text-gray-400">Note moyenne</div>
                        </div>
                    </div>
                </div>
            </section>

            {/* CTA Section */}
            <section className="py-20 px-4 bg-gradient-to-r from-yellow-400/10 to-yellow-600/10">
                <div className="container mx-auto text-center">
                    <h2 className="text-4xl font-bold mb-6 text-white">Prêt à enregistrer votre prochain hit ?</h2>
                    <p className="text-xl text-gray-300 mb-8 max-w-2xl mx-auto">
                        Réservez votre session d'enregistrement dès maintenant et donnez vie à votre musique
                    </p>
                    <Link href="/booking">
                        <button className="bg-yellow-400 text-black px-8 py-3 rounded-lg font-semibold hover:bg-yellow-500 transition-colors text-lg">
                            Réserver maintenant
                        </button>
                    </Link>
                </div>
            </section>
        </div>
    )
}

// Composant ServiceCard
function ServiceCard({
                         title,
                         description,
                         features,
                     }: {
    title: string
    description: string
    features: string[]
}) {
    return (
        <div className="bg-gray-800/50 border border-gray-700 hover:border-yellow-400/50 transition-all duration-300 rounded-lg p-6 group">
            <div className="w-12 h-12 bg-yellow-400/20 rounded-lg flex items-center justify-center mb-4 group-hover:bg-yellow-400/30 transition-colors">
                <div className="w-6 h-6 bg-yellow-400 rounded"></div>
            </div>
            <h3 className="text-white text-xl font-semibold mb-2">{title}</h3>
            <p className="text-gray-400 mb-4">{description}</p>
            <ul className="text-gray-300 space-y-2">
                {features.map((feature, index) => (
                    <li key={index} className="flex items-start">
                        <span className="text-yellow-400 mr-2">•</span>
                        {feature}
                    </li>
                ))}
            </ul>
        </div>
    )
}
