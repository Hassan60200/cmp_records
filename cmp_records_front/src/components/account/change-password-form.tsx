"use client"

import { useRef, useState } from "react"
import type { FormEvent } from "react"
import { AlertCircle, CheckCircle, KeyRound, Loader2 } from "lucide-react"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { PasswordField } from "@/components/account/password-field"
import { validateChangePassword } from "@/hooks/useAccountSecurity"
import type { ChangePasswordField, ChangePasswordInput, ChangePasswordResult } from "@/hooks/useAccountSecurity"

const EMPTY_FORM: ChangePasswordInput = { currentPassword: "", newPassword: "", confirmPassword: "" }
const FIELD_ORDER: ChangePasswordField[] = ["currentPassword", "newPassword", "confirmPassword"]

interface ChangePasswordFormProps {
    isSubmitting: boolean
    onSubmit: (input: ChangePasswordInput) => Promise<ChangePasswordResult>
}

/** Changement de mot de passe (PATCH /api/me/password) : actuel, nouveau, confirmation (vérifiée localement). */
export function ChangePasswordForm({ isSubmitting, onSubmit }: ChangePasswordFormProps) {
    const [form, setForm] = useState<ChangePasswordInput>(EMPTY_FORM)
    const [errors, setErrors] = useState<Partial<Record<ChangePasswordField, string>>>({})
    const [message, setMessage] = useState<{ type: "success" | "error"; text: string } | null>(null)
    const inputRefs = useRef<Partial<Record<ChangePasswordField, HTMLInputElement | null>>>({})

    const focusFirstError = (fieldErrors: Partial<Record<ChangePasswordField, string>>) => {
        const first = FIELD_ORDER.find((field) => fieldErrors[field])
        if (first) inputRefs.current[first]?.focus()
    }

    const update = (field: ChangePasswordField) => (value: string) => {
        setForm((prev) => ({ ...prev, [field]: value }))
        setErrors((prev) => ({ ...prev, [field]: undefined }))
    }

    const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault()
        setMessage(null)

        const localErrors = validateChangePassword(form)
        setErrors(localErrors)
        if (Object.keys(localErrors).length > 0) {
            focusFirstError(localErrors)
            return
        }

        const result = await onSubmit(form)
        if (result.ok) {
            setForm(EMPTY_FORM)
            setMessage({ type: "success", text: result.message })
            return
        }
        if (result.field) {
            const fieldErrors = { [result.field]: result.message }
            setErrors(fieldErrors)
            focusFirstError(fieldErrors)
        } else {
            setMessage({ type: "error", text: result.message })
        }
    }

    return (
        <Card className="border-gray-700 bg-gray-900/50">
            <CardHeader>
                <div className="flex items-center gap-3">
                    <KeyRound className="h-5 w-5 text-yellow-400" aria-hidden="true" />
                    <CardTitle className="text-white">Changer de mot de passe</CardTitle>
                </div>
                <CardDescription className="text-gray-400">
                    Votre session reste ouverte après le changement.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form onSubmit={(e) => void handleSubmit(e)} noValidate className="max-w-md space-y-4">
                    <PasswordField
                        id="currentPassword"
                        label="Mot de passe actuel"
                        autoComplete="current-password"
                        value={form.currentPassword}
                        onChange={update("currentPassword")}
                        error={errors.currentPassword}
                        disabled={isSubmitting}
                        ref={(el) => {
                            inputRefs.current.currentPassword = el
                        }}
                    />
                    <PasswordField
                        id="newPassword"
                        label="Nouveau mot de passe"
                        autoComplete="new-password"
                        value={form.newPassword}
                        onChange={update("newPassword")}
                        error={errors.newPassword}
                        hint="Conseil : choisissez un mot de passe long (12 caractères ou plus) que vous n'utilisez nulle part ailleurs."
                        disabled={isSubmitting}
                        ref={(el) => {
                            inputRefs.current.newPassword = el
                        }}
                    />
                    <PasswordField
                        id="confirmPassword"
                        label="Confirmer le nouveau mot de passe"
                        autoComplete="new-password"
                        value={form.confirmPassword}
                        onChange={update("confirmPassword")}
                        error={errors.confirmPassword}
                        disabled={isSubmitting}
                        ref={(el) => {
                            inputRefs.current.confirmPassword = el
                        }}
                    />

                    {/* Zone toujours présente pour que les lecteurs d'écran annoncent le résultat */}
                    <div aria-live="polite" aria-atomic="true">
                        {message && (
                            <div
                                className={
                                    message.type === "success"
                                        ? "flex items-center rounded-lg border border-green-700 bg-green-900/50 p-3 text-sm text-green-200"
                                        : "flex items-center rounded-lg border border-red-700 bg-red-900/50 p-3 text-sm text-red-200"
                                }
                            >
                                {message.type === "success" ? (
                                    <CheckCircle className="mr-2 h-4 w-4 shrink-0" aria-hidden="true" />
                                ) : (
                                    <AlertCircle className="mr-2 h-4 w-4 shrink-0" aria-hidden="true" />
                                )}
                                {message.text}
                            </div>
                        )}
                    </div>

                    <Button type="submit" disabled={isSubmitting} className="bg-yellow-400 text-black hover:bg-yellow-500">
                        {isSubmitting && <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />}
                        {isSubmitting ? "Modification…" : "Modifier le mot de passe"}
                    </Button>
                </form>
            </CardContent>
        </Card>
    )
}
