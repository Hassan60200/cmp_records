export default function NavBar() {
    return (
        <div className="mt-6 bg-dark-900">
            <nav className="">
                <div className="flex items-center justify-between h-16">
                    <div className="flex-shrink-0">
                        <a href="/" className="flex items-center">
                            <img
                                src="/cpm_records_logo.jpg"
                                alt="CMP Records Logo"
                                className="h-10 w-30 object-cover"
                            />
                        </a>
                    </div>

                    <div className="hidden sm:flex space-x-6">
                        <a href="/" className="text-white text-base font-medium hover:text-yellow-400 transition">
                            Accueil
                        </a>
                        <a href="/contact" className="text-white text-base font-medium hover:text-yellow-400 transition">
                            Contact
                        </a>
                    </div>

                    <div className="hidden sm:flex space-x-4">
                        <a href="/register" className="text-gray-300 hover:text-white px-3 py-2 rounded-md text-base font-medium">
                            Inscription
                        </a>
                        <a href="/login" className="text-gray-300 hover:text-white px-3 py-2 rounded-md text-base font-medium">
                            Connexion
                        </a>
                    </div>
                </div>
            </nav>
        </div>
    );
}
