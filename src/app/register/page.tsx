'use client';
import { useState } from 'react';
import Image from 'next/image';

export default function Register() {

    const [email, setEmail] = useState('');
    const [firstName, setFirstName] = useState('');
    const [lastName, setLastName] = useState('');
    const [cellPhone, setCellPhone] = useState('');
    const [password, setPassword] = useState('');
    const [error, setError] = useState('');
    const [message, setMessage] = useState<string | null>(null);

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();

        try {
            const response = await fetch('https://localhost:8000/api/registration', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ email, password, firstName, lastName, cellPhone }),
            });
            console.log(response)

            if (response.status === 201) {
                setMessage('Inscription réussie 🎉');
                setEmail('');
                setPassword('');
                setFirstName('');
                setLastName('');
                setCellPhone('');
            } else {
                const data = await response.json();
                setMessage(`Erreur : ${data.error || 'Inscription échouée'}`);
            }
        } catch (err) {
            setMessage('Erreur de connexion au serveur.');
        }
    };
    return (
        <div className="min-h-screen flex flex-col justify-center items-center bg-gray-100 dark:bg-gray-900 px-4">
            <div className="w-full max-w-sm space-y-8">
                <div className="text-center">
                    <Image
                        src="/cpm_records_logo.jpg"
                        alt="Logo de l'entreprise"
                        width={48}
                        height={48}
                        className="mx-auto h-12 w-auto"
                    />
                    <h2 className="mt-6 text-2xl font-bold text-gray-900 dark:text-white">
                        Créez votre compte
                    </h2>
                </div>

                <form className="bg-white dark:bg-gray-800 shadow-md rounded-2xl px-6 py-8 space-y-6" action="#" method="POST" onSubmit={handleSubmit}>
                    <div>
                        <label
                            htmlFor="firstName"
                            className="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1"
                        >
                            Prénom
                        </label>
                        <input
                            type="text"
                            name="firstName"
                            id="firstName"
                            required
                            autoComplete="Prénom"
                            value={firstName}
                            onChange={(e) => setFirstName(e.target.value)}
                            placeholder="Prenom"
                            className="w-full px-4 py-2 text-sm text-gray-900 bg-gray-50 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 dark:bg-gray-700 dark:text-white dark:border-gray-600 dark:placeholder-gray-400 dark:focus:ring-indigo-500 dark:focus:border-indigo-500"
                        />
                    </div>
                    <div>
                        <label
                            htmlFor="lastName"
                            className="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1"
                        >
                           Nom
                        </label>
                        <input
                            type="text"
                            name="lastName"
                            id="lastName"
                            required
                            autoComplete="Nom"
                            value={lastName}
                            onChange={(e) => setLastName(e.target.value)}
                            placeholder="Nom"
                            className="w-full px-4 py-2 text-sm text-gray-900 bg-gray-50 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 dark:bg-gray-700 dark:text-white dark:border-gray-600 dark:placeholder-gray-400 dark:focus:ring-indigo-500 dark:focus:border-indigo-500"
                        />
                    </div>
                    <div>
                        <label
                            htmlFor="cellPhone"
                            className="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1"
                        >
                            N° de téléphone portable
                        </label>
                        <input
                            type="tel"
                            name="cellPhone"
                            id="cellPhone"
                            required
                            autoComplete="cellPhone"
                            value={cellPhone}
                            onChange={(e) => setCellPhone(e.target.value)}
                            placeholder="06XXXXXXXX"
                            className="w-full px-4 py-2 text-sm text-gray-900 bg-gray-50 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 dark:bg-gray-700 dark:text-white dark:border-gray-600 dark:placeholder-gray-400 dark:focus:ring-indigo-500 dark:focus:border-indigo-500"
                        />
                    </div>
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
                            value={email}
                            onChange={(e) => setEmail(e.target.value)}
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
                            value={password}
                            onChange={(e) => setPassword(e.target.value)}
                            placeholder="••••••••"                            className="w-full px-4 py-2 text-sm text-gray-900 bg-gray-50 border border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 dark:bg-gray-700 dark:text-white dark:border-gray-600 dark:placeholder-gray-400 dark:focus:ring-indigo-500 dark:focus:border-indigo-500"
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

                {message && (
                    <p className="text-center text-sm mt-4 text-red-500 dark:text-red-400">{message}</p>
                )}
            </div>
        </div>
    );
}
