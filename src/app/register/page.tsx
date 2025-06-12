'use client';

export default function Register() {
    return (
        <div className="min-h-screen flex flex-col justify-center items-center bg-gray-100 dark:bg-gray-900 px-4">
            <div className="w-full max-w-sm space-y-8">
                <div className="text-center">
                    <img
                        className="mx-auto h-12 w-auto"
                        src="/cpm_records_logo.jpg"
                        alt="Logo de l'entreprise"
                    />
                    <h2 className="mt-6 text-2xl font-bold text-gray-900 dark:text-white">
                        Créez votre compte
                    </h2>
                </div>

                <form className="bg-white dark:bg-gray-800 shadow-md rounded-2xl px-6 py-8 space-y-6" action="#" method="POST">
                    <div>
                        <label
                            htmlFor="email"
                            className="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1"
                        >
                            Adresse e-mail
                        </label>
                        <input
                            type="email"
                            name="email"
                            id="email"
                            required
                            autoComplete="email"
                            placeholder="votre@email.com"
                            className="w-full px-4 py-2 text-sm text-gray-900 bg-gray-50 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 dark:bg-gray-700 dark:text-white dark:border-gray-600 dark:placeholder-gray-400 dark:focus:ring-indigo-500 dark:focus:border-indigo-500"
                        />
                    </div>

                    <div>
                        <label
                            htmlFor="password"
                            className="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1"
                        >
                            Mot de passe
                        </label>
                        <input
                            type="password"
                            name="password"
                            id="password"
                            required
                            autoComplete="new-password"
                            placeholder="••••••••"
                            className="w-full px-4 py-2 text-sm text-gray-900 bg-gray-50 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 dark:bg-gray-700 dark:text-white dark:border-gray-600 dark:placeholder-gray-400 dark:focus:ring-indigo-500 dark:focus:border-indigo-500"
                        />
                    </div>

                    <div>
                        <button
                            type="submit"
                            className="w-full py-2.5 px-4 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg focus:outline-none focus:ring-4 focus:ring-indigo-300 dark:bg-indigo-500 dark:hover:bg-indigo-600 dark:focus:ring-indigo-700"
                        >
                            S’inscrire
                        </button>
                    </div>
                </form>

                <p className="text-center text-sm text-gray-600 dark:text-gray-400">
                    Déjà inscrit ?{' '}
                    <a href="/login" className="font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                        Se connecter
                    </a>
                </p>
            </div>
        </div>
    );
}
