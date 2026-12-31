"use client"

import { apiFetch, readApiError } from "@/lib/api"
import type React from "react"

import { useState, useEffect } from "react"
import { useSearchParams } from "next/navigation"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Alert, AlertDescription } from "@/components/ui/alert"
import { ArrowLeft, Lock, Eye, EyeOff, CheckCircle, AlertCircle } from "lucide-react"
import Link from "next/link"

// Message du back pour un jeton inconnu, expiré ou déjà utilisé (POST /reset/password, 400 {error})
const INVALID_TOKEN_ERROR = "Token invalide ou expiré"

const INVITATION_LINK_INVALID =
  "Ce lien d'invitation n'est plus valable (expiré ou déjà utilisé). Contactez le studio pour recevoir une nouvelle invitation."
const RESET_LINK_INVALID =
  "Ce lien de réinitialisation n'est plus valable (expiré ou déjà utilisé). Demandez un nouveau lien."

/**
 * Définition du mot de passe par un lien à usage unique : mot de passe oublié (`?token=…`) ou invitation d'un compte
 * créé par le studio (`?token=…&invitation=1`). Même route back (POST /reset/password, GET /verify/{token}) ;
 * GET /verify/{token} ne renvoie que `{valid}` : l'invitation n'est reconnue que par le paramètre `invitation=1`
 * du lien de l'e-mail, qui ne change que les textes.
 */
export default function ResetPasswordConfirmPage() {
  const searchParams = useSearchParams()
  const token = searchParams.get("token") ?? ""
  const isInvitation = searchParams.get("invitation") === "1"
  const invalidLinkMessage = isInvitation ? INVITATION_LINK_INVALID : RESET_LINK_INVALID
  const [password, setPassword] = useState("")
  const [confirmPassword, setConfirmPassword] = useState("")
  const [showPassword, setShowPassword] = useState(false)
  const [showConfirmPassword, setShowConfirmPassword] = useState(false)
  const [isLoading, setIsLoading] = useState(false)
  const [isSuccess, setIsSuccess] = useState(false)
  const [error, setError] = useState("")
  // Lien vérifié dès l'ouverture (GET /verify/{token}) : pas de saisie inutile sur un lien expiré
  const [linkInvalid, setLinkInvalid] = useState(false)

  useEffect(() => {
    if (!token) return
    const controller = new AbortController()
    const verify = async () => {
      try {
        const response = await apiFetch(`/verify/${encodeURIComponent(token)}`, { auth: false, signal: controller.signal })
        if (!response.ok) return // vérification indisponible : le back tranchera à l'envoi
        const data = (await response.json()) as { valid?: unknown }
        if (!controller.signal.aborted && data.valid === false) setLinkInvalid(true)
      } catch {
        // Requête annulée ou API injoignable : rien à afficher avant l'envoi
      }
    }
    void verify()
    return () => controller.abort()
  }, [token])

  const missingTokenMessage = isInvitation
    ? "Lien d'invitation incomplet : ouvrez le lien reçu par e-mail ou contactez le studio."
    : "Token de réinitialisation manquant ou invalide"
  const displayedError = !token ? missingTokenMessage : linkInvalid ? invalidLinkMessage : error

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setError("")

    if (password !== confirmPassword) {
      setError("Les mots de passe ne correspondent pas")
      return
    }

    if (password.length < 8) {
      setError("Le mot de passe doit contenir au moins 8 caractères")
      return
    }

    setIsLoading(true)

    try {
      const response = await apiFetch("/reset/password", {
        method: "POST",
        auth: false,
        body: JSON.stringify({ token, password }),
      })

      if (response.ok) {
        setIsSuccess(true)
      } else {
        // 400 {error} jeton invalide, 403 {message} origine refusée…
        const message = await readApiError(response, "Une erreur est survenue")
        if (message === INVALID_TOKEN_ERROR) setLinkInvalid(true)
        else setError(message)
      }
    } catch {
      // Échec réseau (API injoignable) : le message suffit, aucun détail technique à afficher
      setError("Erreur de connexion au serveur")
    } finally {
      setIsLoading(false)
    }
  }

  return (
    <div className="min-h-screen bg-black text-white flex items-center justify-center px-4">
      <div className="w-full max-w-md">
        <div className="text-center mb-8">
          <Link
            href="/"
            className="inline-flex items-center text-yellow-400 hover:text-yellow-300 transition-colors mb-6"
          >
            <ArrowLeft className="h-4 w-4 mr-2" />
            Retour à l&apos;accueil
          </Link>
          <h1 className="text-3xl font-bold mb-2 bg-gradient-to-r from-white via-yellow-400 to-white bg-clip-text text-transparent">
            CMP RECORDS
          </h1>
          <div className="inline-block bg-yellow-400/20 text-yellow-400 border border-yellow-400/30 px-3 py-1 rounded-full text-sm">
            Studio Professionnel
          </div>
        </div>

        <Card className="bg-gray-800/50 border-gray-700">
          <CardHeader className="text-center">
            <div className="w-12 h-12 bg-yellow-400/20 rounded-lg flex items-center justify-center mx-auto mb-4">
              <Lock className="h-6 w-6 text-yellow-400" />
            </div>
            <CardTitle className="text-white text-2xl">
              {isInvitation
                ? isSuccess
                  ? "Mot de passe enregistré !"
                  : "Bienvenue, choisissez votre mot de passe"
                : isSuccess
                  ? "Mot de passe modifié !"
                  : "Nouveau mot de passe"}
            </CardTitle>
            <CardDescription className="text-gray-400">
              {isInvitation
                ? isSuccess
                  ? "Votre compte CMP Records est prêt"
                  : "Le studio vous a créé un compte : choisissez le mot de passe qui vous servira à vous connecter"
                : isSuccess
                  ? "Votre mot de passe a été mis à jour avec succès"
                  : "Choisissez un nouveau mot de passe sécurisé"}
            </CardDescription>
          </CardHeader>
          <CardContent>
            {isSuccess ? (
              <div className="space-y-4">
                <Alert role="status" className="bg-green-900/20 border-green-400/30">
                  <CheckCircle className="h-4 w-4 text-green-400" aria-hidden="true" />
                  <AlertDescription className="text-green-400">
                    {isInvitation
                      ? "Votre mot de passe est enregistré. Connectez-vous avec votre adresse e-mail et ce mot de passe pour réserver et suivre vos séances."
                      : "Votre mot de passe a été modifié avec succès !"}
                  </AlertDescription>
                </Alert>
                <div className="text-center">
                  <Link href="/login">
                    <Button className="w-full bg-yellow-400 text-black hover:bg-yellow-500 font-semibold">
                      Se connecter
                    </Button>
                  </Link>
                </div>
              </div>
            ) : (
              <form onSubmit={handleSubmit} className="space-y-4">
                <div className="space-y-2">
                  <Label htmlFor="password" className="text-white">
                    {isInvitation ? "Mot de passe" : "Nouveau mot de passe"}
                  </Label>
                  <div className="relative">
                    <Lock className="absolute left-3 top-3 h-4 w-4 text-gray-400" />
                    <Input
                      id="password"
                      type={showPassword ? "text" : "password"}
                      placeholder={isInvitation ? "Choisissez votre mot de passe" : "Entrez votre nouveau mot de passe"}
                      value={password}
                      onChange={(e) => setPassword(e.target.value)}
                      required
                      className="pl-10 pr-10 bg-gray-900/50 border-gray-600 text-white placeholder:text-gray-400 focus:border-yellow-400"
                    />
                    <button
                      type="button"
                      onClick={() => setShowPassword(!showPassword)}
                      className="absolute right-3 top-3 text-gray-400 hover:text-white"
                    >
                      {showPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                    </button>
                  </div>
                </div>

                <div className="space-y-2">
                  <Label htmlFor="confirmPassword" className="text-white">
                    Confirmer le mot de passe
                  </Label>
                  <div className="relative">
                    <Lock className="absolute left-3 top-3 h-4 w-4 text-gray-400" />
                    <Input
                      id="confirmPassword"
                      type={showConfirmPassword ? "text" : "password"}
                      placeholder={isInvitation ? "Confirmez votre mot de passe" : "Confirmez votre nouveau mot de passe"}
                      value={confirmPassword}
                      onChange={(e) => setConfirmPassword(e.target.value)}
                      required
                      className="pl-10 pr-10 bg-gray-900/50 border-gray-600 text-white placeholder:text-gray-400 focus:border-yellow-400"
                    />
                    <button
                      type="button"
                      onClick={() => setShowConfirmPassword(!showConfirmPassword)}
                      className="absolute right-3 top-3 text-gray-400 hover:text-white"
                    >
                      {showConfirmPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                    </button>
                  </div>
                </div>

                {displayedError && (
                  <Alert role="alert" className="bg-red-900/20 border-red-400/30">
                    <AlertCircle className="h-4 w-4 text-red-400" aria-hidden="true" />
                    <AlertDescription className="text-red-400">
                      {displayedError}
                      {(linkInvalid || !token) && (
                        <Link
                          href={isInvitation ? "/contact" : "/forgot-password"}
                          className="mt-1 block underline text-red-300 hover:text-red-200"
                        >
                          {isInvitation ? "Contacter le studio" : "Demander un nouveau lien"}
                        </Link>
                      )}
                    </AlertDescription>
                  </Alert>
                )}

                <div className="text-xs text-gray-400 space-y-1">
                  <p>Le mot de passe doit contenir :</p>
                  <ul className="list-disc list-inside space-y-1 ml-2">
                    <li>Au moins 8 caractères</li>
                    <li>Une majuscule et une minuscule</li>
                    <li>Au moins un chiffre</li>
                  </ul>
                </div>

                <Button
                  type="submit"
                  disabled={isLoading || !token || linkInvalid}
                  className="w-full bg-yellow-400 text-black hover:bg-yellow-500 font-semibold"
                >
                  {isInvitation
                    ? isLoading
                      ? "Enregistrement en cours..."
                      : "Enregistrer mon mot de passe"
                    : isLoading
                      ? "Modification en cours..."
                      : "Modifier le mot de passe"}
                </Button>
              </form>
            )}
          </CardContent>
        </Card>

        {/* Footer */}
        <div className="text-center mt-8 text-gray-500 text-sm">
          <p>© 2024 CMP Records - Studio d&apos;enregistrement professionnel</p>
        </div>
      </div>
    </div>
  )
}
