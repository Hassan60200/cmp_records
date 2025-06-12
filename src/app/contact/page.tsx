'use client';

export default function Contact() {
    return (
        <div className="min-h-screen flex items-center justify-center bg-gray-100 dark:bg-gray-900 px-4">
            <div className="w-full max-w-md p-6 bg-white border border-gray-200 rounded-2xl shadow-lg dark:bg-gray-800 dark:border-gray-700">
                <h1 className="text-2xl font-bold text-center text-gray-800 dark:text-white mb-6">
                    Prise de contact
                </h1>
                <form>
                    <div className="mb-4">
                        <label
                            htmlFor="first_name"
                            className="block mb-2 text-sm font-medium text-gray-700 dark:text-gray-200"
                        >
                            Prénom
                        </label>
                        <input
                            type="text"
                            id="first_name"
                            placeholder="Jean"
                            required
                            className="w-full px-4 py-2 text-sm text-gray-900 bg-gray-50 border border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white dark:border-gray-600 dark:placeholder-gray-400 dark:focus:ring-blue-500 dark:focus:border-blue-500"
                        />
                    </div>

                    <div className="mb-4">
                        <label
                            htmlFor="message"
                            className="block mb-2 text-sm font-medium text-gray-700 dark:text-gray-200"
                        >
                            Votre message
                        </label>
                        <textarea
                            id="message"
                            rows={4}
                            placeholder="Écrivez votre message ici..."
                            className="w-full px-4 py-2 text-sm text-gray-900 bg-gray-50 border border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white dark:border-gray-600 dark:placeholder-gray-400 dark:focus:ring-blue-500 dark:focus:border-blue-500"
                        ></textarea>
                    </div>

                    <button
                        type="submit"
                        className="w-full py-2.5 px-4 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 focus:outline-none focus:ring-4 focus:ring-green-300 dark:bg-green-500 dark:hover:bg-green-600 dark:focus:ring-green-700"
                    >
                        Envoyer
                    </button>
                </form>
            </div>
        </div>
    );
}
