"use client"

import { useState } from "react"
import type { Ref } from "react"
import { Eye, EyeOff } from "lucide-react"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { cn } from "@/lib/utils"

interface PasswordFieldProps {
    id: string
    label: string
    value: string
    onChange: (value: string) => void
    autoComplete: "current-password" | "new-password"
    error?: string
    // Texte d'aide affiché sous le champ (non bloquant), lu avec le champ
    hint?: string
    disabled?: boolean
    ref?: Ref<HTMLInputElement>
}

/** Champ mot de passe avec label, bouton afficher / masquer, aide et erreur liées par aria-describedby. */
export function PasswordField({ id, label, value, onChange, autoComplete, error, hint, disabled, ref }: PasswordFieldProps) {
    const [visible, setVisible] = useState(false)
    const hintId = `${id}-hint`
    const errorId = `${id}-error`
    const describedBy = [hint ? hintId : null, error ? errorId : null].filter(Boolean).join(" ") || undefined

    return (
        <div className="space-y-2">
            <Label htmlFor={id} className="text-gray-300">
                {label}
            </Label>
            <div className="relative">
                <Input
                    ref={ref}
                    id={id}
                    type={visible ? "text" : "password"}
                    value={value}
                    onChange={(e) => onChange(e.target.value)}
                    autoComplete={autoComplete}
                    disabled={disabled}
                    aria-invalid={error ? true : undefined}
                    aria-describedby={describedBy}
                    className={cn(
                        "border-gray-600 bg-gray-800/50 pr-11 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 disabled:opacity-50",
                        error && "border-red-500",
                    )}
                />
                <button
                    type="button"
                    onClick={() => setVisible((v) => !v)}
                    disabled={disabled}
                    aria-pressed={visible}
                    aria-label={visible ? `Masquer : ${label}` : `Afficher : ${label}`}
                    className="absolute inset-y-0 right-0 flex w-10 items-center justify-center rounded-r-md text-gray-400 outline-none hover:text-white focus-visible:ring-2 focus-visible:ring-yellow-400 disabled:opacity-50"
                >
                    {visible ? <EyeOff className="h-4 w-4" aria-hidden="true" /> : <Eye className="h-4 w-4" aria-hidden="true" />}
                </button>
            </div>
            {hint && (
                <p id={hintId} className="text-xs text-gray-400">
                    {hint}
                </p>
            )}
            {error && (
                <p id={errorId} className="text-xs text-red-400">
                    {error}
                </p>
            )}
        </div>
    )
}
