'use client';
import { Button } from "@/components/ui/button"
import { AlertTriangle } from "lucide-react"
export default function ErrorPage() {
    return (
        <div className="min-h-screen bg-black flex items-center justify-center px-4">
            <div className="text-center max-w-md">
                <AlertTriangle className="h-16 w-16 text-yellow-400 mx-auto mb-4" />
                <h2 className="text-2xl font-bold text-white mb-4">Une erreur s'est produite</h2>
                <p className="text-gray-400 mb-6">Désolé, quelque chose s'est mal passé. Veuillez réessayer.</p>
                <Button onClick={reset} className="bg-yellow-400 text-black hover:bg-yellow-500">
                    Réessayer
                </Button>
            </div>
        </div>
    );
}