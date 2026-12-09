"use client"

import { useId, useRef, useState } from "react"
import type { ComponentProps, FormEvent } from "react"
import { AlertCircle, Loader2, UserPlus } from "lucide-react"
import { Button } from "@/components/ui/button"
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import type { CreateCustomerResult, NewCustomer } from "@/hooks/useAdminUsers"

// Mêmes règles que le domaine côté back (PersonName : 255 caractères ; PhoneNumber : 10 chiffres commençant par 0,
// espaces / points / tirets ignorés, +33 ou 0033 remplacé par 0). Contrôle léger : le back reste la référence.
const NAME_MAX_LENGTH = 255
const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
const PHONE_FORMAT_MESSAGE = "Le numéro de téléphone doit contenir 10 chiffres et commencer par 0 (ex. 06 12 34 56 78)."

type Field = keyof NewCustomer
type FieldErrors = Partial<Record<Field, string>>

const FIELDS: Field[] = ["firstName", "lastName", "email", "phone"]

const inputClass = "bg-gray-800/50 border-gray-600 text-white placeholder:text-gray-500 focus-visible:border-yellow-400"

function isValidFrenchPhone(value: string): boolean {
    let digits = value.replace(/[\s  .-]+/g, "")
    if (digits.startsWith("+33")) digits = `0${digits.slice(3)}`
    else if (digits.startsWith("0033")) digits = `0${digits.slice(4)}`
    return /^0\d{9}$/.test(digits)
}

function validate(values: NewCustomer): FieldErrors {
    const errors: FieldErrors = {}
    if (!values.firstName) errors.firstName = "Le prénom est obligatoire."
    else if (values.firstName.length > NAME_MAX_LENGTH) errors.firstName = `Le prénom ne peut pas dépasser ${NAME_MAX_LENGTH} caractères.`
    if (!values.lastName) errors.lastName = "Le nom est obligatoire."
    else if (values.lastName.length > NAME_MAX_LENGTH) errors.lastName = `Le nom ne peut pas dépasser ${NAME_MAX_LENGTH} caractères.`
    if (!values.email) errors.email = "L'adresse e-mail est obligatoire."
    else if (!EMAIL_PATTERN.test(values.email)) errors.email = "L'adresse e-mail n'est pas valide (ex. nom@exemple.fr)."
    if (!values.phone) errors.phone = "Le numéro de téléphone est obligatoire."
    else if (!isValidFrenchPhone(values.phone)) errors.phone = PHONE_FORMAT_MESSAGE
    return errors
}

export type CreatedCustomer = Extract<CreateCustomerResult, { ok: true }>

interface CustomerFormDialogProps {
    open: boolean
    onOpenChange: (open: boolean) => void
    /** Création (POST /admin/users), fournie par useAdminUsers. */
    onCreate: (input: NewCustomer) => Promise<CreateCustomerResult>
    /** Compte créé : le parent ferme le dialogue et affiche le message (succès ou invitation à renvoyer). */
    onCreated: (result: CreatedCustomer) => void
    /**
     * Action proposée quand l'adresse est déjà utilisée (409 avec l'id du compte existant) : par exemple mettre en
     * évidence la ligne dans la liste, ou choisir ce client dans le planning. Absente : seul le message est affiché.
     */
    existingAccountAction?: { label: string; onSelect: (existingUserId: number) => void }
}

/**
 * Dialogue « Nouveau client » (compte créé par le studio) : prénom, nom, e-mail, téléphone. Aucun mot de passe ni rôle :
 * le client reçoit un e-mail d'invitation pour définir son mot de passe. Partagé par /admin/users et le planning.
 */
export function CustomerFormDialog({ open, onOpenChange, onCreate, onCreated, existingAccountAction }: CustomerFormDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="bg-gray-900 border-gray-700 text-white max-h-[90vh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Nouveau client</DialogTitle>
                    <DialogDescription className="text-gray-400">
                        Le compte est créé sans mot de passe : le client reçoit par e-mail un lien pour le choisir.
                    </DialogDescription>
                </DialogHeader>
                {/* Monté à chaque ouverture : formulaire vide */}
                {open && (
                    <CustomerForm
                        onCreate={onCreate}
                        onCreated={onCreated}
                        onCancel={() => onOpenChange(false)}
                        existingAccountAction={existingAccountAction}
                    />
                )}
            </DialogContent>
        </Dialog>
    )
}

interface CustomerFormProps {
    onCreate: CustomerFormDialogProps["onCreate"]
    onCreated: CustomerFormDialogProps["onCreated"]
    onCancel: () => void
    existingAccountAction?: CustomerFormDialogProps["existingAccountAction"]
}

function CustomerForm({ onCreate, onCreated, onCancel, existingAccountAction }: CustomerFormProps) {
    const id = useId()
    const [values, setValues] = useState<NewCustomer>({ firstName: "", lastName: "", email: "", phone: "" })
    const [errors, setErrors] = useState<FieldErrors>({})
    const [formError, setFormError] = useState<string | null>(null)
    const [existingUserId, setExistingUserId] = useState<number | null>(null)
    const [isSubmitting, setIsSubmitting] = useState(false)
    const inputs = useRef<Partial<Record<Field, HTMLInputElement | null>>>({})

    const fieldId = (field: Field) => `${id}-${field}`
    const errorId = (field: Field) => `${id}-${field}-error`

    const setValue = (field: Field, value: string) => {
        setValues((current) => ({ ...current, [field]: value }))
        if (errors[field]) setErrors((current) => ({ ...current, [field]: undefined }))
        if (field === "email") setExistingUserId(null)
    }

    const handleSubmit = async (e: FormEvent) => {
        e.preventDefault()
        setFormError(null)
        setExistingUserId(null)
        const trimmed: NewCustomer = {
            firstName: values.firstName.trim(),
            lastName: values.lastName.trim(),
            email: values.email.trim(),
            phone: values.phone.trim(),
        }
        const nextErrors = validate(trimmed)
        setErrors(nextErrors)
        const firstInvalid = FIELDS.find((field) => nextErrors[field])
        if (firstInvalid) {
            inputs.current[firstInvalid]?.focus()
            return
        }

        setIsSubmitting(true)
        const result = await onCreate(trimmed)
        setIsSubmitting(false)
        if (result.ok) {
            onCreated(result)
            return
        }
        setFormError(result.message)
        if (result.existingUserId !== undefined) setExistingUserId(result.existingUserId)
    }

    const textField = (field: Field, label: string, props: ComponentProps<typeof Input>, hint?: string) => {
        const hintId = hint ? `${id}-${field}-hint` : undefined
        // 409 : l'adresse e-mail est signalée comme le champ en cause
        const invalid = Boolean(errors[field]) || (field === "email" && existingUserId !== null)
        return (
            <div className="space-y-2">
                <Label htmlFor={fieldId(field)} className="text-gray-300">
                    {label} *
                </Label>
                <Input
                    ref={(el) => {
                        inputs.current[field] = el
                    }}
                    id={fieldId(field)}
                    value={values[field]}
                    onChange={(e) => setValue(field, e.target.value)}
                    required
                    aria-invalid={invalid ? true : undefined}
                    aria-describedby={[hintId, errors[field] ? errorId(field) : undefined].filter(Boolean).join(" ") || undefined}
                    className={inputClass}
                    {...props}
                />
                {hint && (
                    <p id={hintId} className="text-xs text-gray-500">
                        {hint}
                    </p>
                )}
                {errors[field] && (
                    <p id={errorId(field)} className="text-sm text-red-300">
                        {errors[field]}
                    </p>
                )}
            </div>
        )
    }

    return (
        <form onSubmit={(e) => void handleSubmit(e)} noValidate className="space-y-4">
            <div className="grid gap-4 sm:grid-cols-2">
                {textField("firstName", "Prénom", { autoComplete: "off", maxLength: NAME_MAX_LENGTH })}
                {textField("lastName", "Nom", { autoComplete: "off", maxLength: NAME_MAX_LENGTH })}
            </div>
            {textField(
                "email",
                "Adresse e-mail",
                { type: "email", autoComplete: "off", spellCheck: false },
                "L'invitation à choisir un mot de passe est envoyée à cette adresse.",
            )}
            {textField("phone", "Téléphone", { type: "tel", inputMode: "tel", autoComplete: "off", placeholder: "06 12 34 56 78" })}

            {formError && (
                <div role="alert" className="space-y-3 rounded-md border border-red-700 bg-red-900/50 p-3 text-sm text-red-200">
                    <p className="flex items-start gap-2">
                        <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                        <span>
                            {formError}
                            {existingUserId !== null && ` (compte n° ${existingUserId}).`}
                        </span>
                    </p>
                    {existingUserId !== null && existingAccountAction && (
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={() => existingAccountAction.onSelect(existingUserId)}
                            className="border-red-400 bg-transparent text-red-100 hover:bg-red-900 hover:text-white"
                        >
                            {existingAccountAction.label}
                        </Button>
                    )}
                </div>
            )}

            <div className="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                <Button
                    type="button"
                    variant="outline"
                    onClick={onCancel}
                    disabled={isSubmitting}
                    className="border-gray-600 bg-transparent text-gray-300 hover:bg-gray-800"
                >
                    Annuler
                </Button>
                <Button type="submit" disabled={isSubmitting} className="bg-yellow-400 text-black hover:bg-yellow-500">
                    {isSubmitting ? (
                        <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />
                    ) : (
                        <UserPlus className="h-4 w-4" aria-hidden="true" />
                    )}
                    {isSubmitting ? "Création en cours…" : "Créer le client"}
                </Button>
            </div>
        </form>
    )
}
