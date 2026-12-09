"use client"

import { useState } from "react"
import type { FormEvent } from "react"
import { AlertCircle, Loader2 } from "lucide-react"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select"
import { Switch } from "@/components/ui/switch"
import { Textarea } from "@/components/ui/textarea"
import type { AdminService, NewService, ServiceActionResult, ServiceChanges } from "@/hooks/useAdminServices"
import { centsToEuroInput, parseEurosToCents } from "@/lib/money"
import { formatMinutes } from "@/lib/services"
import {
    DEFAULT_SERVICE_COLOR,
    contrastRatio,
    formatContrastRatio,
    isHexColor,
    normalizeHexColor,
    readableTextColor,
    WHITE,
} from "@/lib/color"
import { cn } from "@/lib/utils"

// Mêmes limites que le domaine côté back (Service, ServiceSlug, MinimumDuration)
const NAME_MAX_LENGTH = 100
const DESCRIPTION_MAX_LENGTH = 1000
const SLUG_PATTERN = /^[a-z0-9]+(-[a-z0-9]+)*$/
const SLUG_MIN_LENGTH = 2
const SLUG_MAX_LENGTH = 50
const MAX_DISPLAY_ORDER = 9999
// Durée minimale : multiples de 30 min, de 30 min à 24 h
const MIN_DURATION_OPTIONS = Array.from({ length: 48 }, (_, i) => (i + 1) * 30)

type Field = "name" | "slug" | "description" | "price" | "displayOrder" | "color"
type FieldErrors = Partial<Record<Field, string>>

const inputClass = "bg-gray-800/50 border-gray-600 text-white placeholder:text-gray-500 focus-visible:border-yellow-400"

interface ServiceFormProps {
    /** Service modifié, ou null pour une création */
    service: AdminService | null
    onCreate: (input: NewService) => Promise<ServiceActionResult>
    onUpdate: (id: string, changes: ServiceChanges) => Promise<ServiceActionResult>
    onDone: () => void
    onCancel: () => void
}

/**
 * Création ou modification d'un service. Le prix est saisi en euros (virgule ou point, 2 décimales au plus) et
 * envoyé en centimes entiers ; champ vide = sans tarif. Le slug n'est saisi qu'à la création (jamais modifié ensuite).
 */
export function ServiceForm({ service, onCreate, onUpdate, onDone, onCancel }: ServiceFormProps) {
    const isEdit = service !== null
    const [name, setName] = useState(service?.name ?? "")
    const [slug, setSlug] = useState("")
    const [description, setDescription] = useState(service?.description ?? "")
    const [price, setPrice] = useState(centsToEuroInput(service?.hourlyPriceCents ?? null))
    const [minDuration, setMinDuration] = useState(String(service?.minDurationMinutes ?? 30))
    const [displayOrder, setDisplayOrder] = useState(service ? String(service.displayOrder) : "")
    const [active, setActive] = useState(service?.active ?? true)
    // Couleur des créneaux du service dans le calendrier : "#RRGGBB" (défaut du back à la création)
    const [color, setColor] = useState(service?.color ?? DEFAULT_SERVICE_COLOR)
    const [errors, setErrors] = useState<FieldErrors>({})
    const [formError, setFormError] = useState<string | null>(null)
    const [isSubmitting, setIsSubmitting] = useState(false)

    const validate = (): { errors: FieldErrors; priceCents: number | null; order: number | undefined } => {
        const next: FieldErrors = {}
        const trimmedName = name.trim()
        if (!trimmedName) next.name = "Le nom est obligatoire."
        else if (trimmedName.length > NAME_MAX_LENGTH) next.name = `Le nom ne peut pas dépasser ${NAME_MAX_LENGTH} caractères.`

        const trimmedSlug = slug.trim()
        if (!isEdit && trimmedSlug) {
            if (!SLUG_PATTERN.test(trimmedSlug) || trimmedSlug.length < SLUG_MIN_LENGTH || trimmedSlug.length > SLUG_MAX_LENGTH)
                next.slug = `De ${SLUG_MIN_LENGTH} à ${SLUG_MAX_LENGTH} caractères : lettres minuscules sans accent, chiffres et tirets (ex. mastering-electro).`
        }

        if (description.length > DESCRIPTION_MAX_LENGTH)
            next.description = `La description ne peut pas dépasser ${DESCRIPTION_MAX_LENGTH} caractères.`

        const parsedPrice = parseEurosToCents(price)
        if (!parsedPrice.ok) next.price = parsedPrice.message

        let order: number | undefined
        const trimmedOrder = displayOrder.trim()
        if (trimmedOrder) {
            if (!/^\d+$/.test(trimmedOrder) || Number(trimmedOrder) > MAX_DISPLAY_ORDER)
                next.displayOrder = `Saisissez un nombre entier entre 0 et ${MAX_DISPLAY_ORDER}.`
            else order = Number(trimmedOrder)
        } else if (isEdit) {
            next.displayOrder = "L'ordre d'affichage est obligatoire."
        }

        if (!isHexColor(color.trim())) next.color = "Saisissez une couleur au format #RRGGBB (ex. #38BDF8)."

        return { errors: next, priceCents: parsedPrice.ok ? parsedPrice.cents : null, order }
    }

    const handleSubmit = async (e: FormEvent) => {
        e.preventDefault()
        setFormError(null)
        const { errors: nextErrors, priceCents, order } = validate()
        setErrors(nextErrors)
        if (Object.keys(nextErrors).length > 0) return

        const minDurationMinutes = Number(minDuration)
        const normalizedColor = normalizeHexColor(color)
        let result: ServiceActionResult
        setIsSubmitting(true)
        if (service) {
            // Seuls les champs modifiés sont envoyés
            const changes: ServiceChanges = {}
            if (name.trim() !== service.name) changes.name = name.trim()
            if (description !== service.description) changes.description = description
            if (priceCents !== service.hourlyPriceCents) changes.hourlyPriceCents = priceCents
            if (minDurationMinutes !== service.minDurationMinutes) changes.minDurationMinutes = minDurationMinutes
            if (order !== undefined && order !== service.displayOrder) changes.displayOrder = order
            if (active !== service.active) changes.active = active
            if (normalizedColor !== normalizeHexColor(service.color)) changes.color = normalizedColor
            result = Object.keys(changes).length === 0 ? { ok: true } : await onUpdate(service.id, changes)
        } else {
            result = await onCreate({
                name: name.trim(),
                ...(slug.trim() ? { slug: slug.trim() } : {}),
                description,
                hourlyPriceCents: priceCents,
                minDurationMinutes,
                ...(order !== undefined ? { displayOrder: order } : {}),
                active,
                color: normalizedColor,
            })
        }
        setIsSubmitting(false)
        if (result.ok) onDone()
        else setFormError(result.message)
    }

    const describedBy = (field: Field, hintId?: string) =>
        [hintId, errors[field] ? `service-${field}-error` : undefined].filter(Boolean).join(" ") || undefined

    const fieldError = (field: Field) =>
        errors[field] && (
            <p id={`service-${field}-error`} className="text-sm text-red-300">
                {errors[field]}
            </p>
        )

    return (
        <form onSubmit={(e) => void handleSubmit(e)} noValidate className="space-y-4">
            {formError && (
                <p role="alert" className="flex items-start gap-2 rounded-md border border-red-700 bg-red-900/50 p-3 text-sm text-red-200">
                    <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                    {formError}
                </p>
            )}

            <div className="space-y-2">
                <Label htmlFor="service-name" className="text-gray-300">
                    Nom *
                </Label>
                <Input
                    id="service-name"
                    value={name}
                    onChange={(e) => setName(e.target.value)}
                    maxLength={NAME_MAX_LENGTH}
                    required
                    aria-invalid={errors.name ? true : undefined}
                    aria-describedby={describedBy("name")}
                    className={inputClass}
                />
                {fieldError("name")}
            </div>

            <div className="space-y-2">
                <Label htmlFor="service-slug" className="text-gray-300">
                    Identifiant (slug)
                </Label>
                {isEdit ? (
                    <Input
                        id="service-slug"
                        value={service.slug}
                        readOnly
                        aria-describedby="service-slug-hint"
                        className="border-gray-700 bg-gray-800/30 font-mono text-gray-400"
                    />
                ) : (
                    <Input
                        id="service-slug"
                        value={slug}
                        onChange={(e) => setSlug(e.target.value)}
                        placeholder="déduit du nom si vide"
                        maxLength={SLUG_MAX_LENGTH}
                        aria-invalid={errors.slug ? true : undefined}
                        aria-describedby={describedBy("slug", "service-slug-hint")}
                        className={cn(inputClass, "font-mono")}
                    />
                )}
                <p id="service-slug-hint" className="text-xs text-gray-500">
                    {isEdit
                        ? "L'identifiant ne peut plus être modifié."
                        : "Facultatif. Unique et définitif : il ne pourra plus être modifié."}
                </p>
                {fieldError("slug")}
            </div>

            <div className="space-y-2">
                <Label htmlFor="service-description" className="text-gray-300">
                    Description
                </Label>
                <Textarea
                    id="service-description"
                    value={description}
                    onChange={(e) => setDescription(e.target.value)}
                    maxLength={DESCRIPTION_MAX_LENGTH}
                    rows={3}
                    aria-invalid={errors.description ? true : undefined}
                    aria-describedby={describedBy("description")}
                    className={inputClass}
                />
                {fieldError("description")}
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
                <div className="space-y-2">
                    <Label htmlFor="service-price" className="text-gray-300">
                        Prix horaire TTC (€)
                    </Label>
                    <Input
                        id="service-price"
                        inputMode="decimal"
                        autoComplete="off"
                        value={price}
                        onChange={(e) => setPrice(e.target.value)}
                        placeholder="Tarif à définir"
                        aria-invalid={errors.price ? true : undefined}
                        aria-describedby={describedBy("price", "service-price-hint")}
                        className={inputClass}
                    />
                    <p id="service-price-hint" className="text-xs text-gray-500">
                        Ex. 45 ou 45,50. Vide = tarif à définir, 0 = gratuit.
                    </p>
                    {fieldError("price")}
                </div>

                <div className="space-y-2">
                    <Label htmlFor="service-min-duration" className="text-gray-300">
                        Durée minimale d&apos;une séance
                    </Label>
                    <Select value={minDuration} onValueChange={setMinDuration}>
                        <SelectTrigger id="service-min-duration" className={cn(inputClass, "w-full")}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent className="max-h-72 bg-gray-800 border-gray-600">
                            {MIN_DURATION_OPTIONS.map((minutes) => (
                                <SelectItem key={minutes} value={String(minutes)} className="text-white hover:bg-gray-700">
                                    {formatMinutes(minutes)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
            </div>

            <ServiceColorField
                color={color}
                serviceName={name.trim()}
                error={errors.color}
                describedBy={describedBy("color", "service-color-hint")}
                onChange={setColor}
            />

            <div className="grid gap-4 sm:grid-cols-2">
                <div className="space-y-2">
                    <Label htmlFor="service-order" className="text-gray-300">
                        Ordre d&apos;affichage{isEdit && " *"}
                    </Label>
                    <Input
                        id="service-order"
                        inputMode="numeric"
                        value={displayOrder}
                        onChange={(e) => setDisplayOrder(e.target.value)}
                        placeholder={isEdit ? undefined : "en dernier si vide"}
                        aria-invalid={errors.displayOrder ? true : undefined}
                        aria-describedby={describedBy("displayOrder", "service-order-hint")}
                        className={inputClass}
                    />
                    <p id="service-order-hint" className="text-xs text-gray-500">
                        Les services sont proposés par ordre croissant.
                    </p>
                    {fieldError("displayOrder")}
                </div>

                <div className="flex items-center gap-3 sm:pt-8">
                    <Switch
                        id="service-active"
                        checked={active}
                        onCheckedChange={setActive}
                        aria-describedby="service-active-hint"
                        className="data-[state=checked]:bg-yellow-400 data-[state=unchecked]:bg-gray-600"
                    />
                    <div>
                        <Label htmlFor="service-active" className="text-gray-300">
                            Proposé à la réservation
                        </Label>
                        <p id="service-active-hint" className="text-xs text-gray-500">
                            Un service inactif n&apos;est plus réservable.
                        </p>
                    </div>
                </div>
            </div>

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
                    {isSubmitting && <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />}
                    {isEdit ? "Enregistrer" : "Créer le service"}
                </Button>
            </div>
        </form>
    )
}

interface ServiceColorFieldProps {
    color: string
    serviceName: string
    error?: string
    describedBy?: string
    onChange: (color: string) => void
}

/**
 * Couleur du service : sélecteur natif, saisie hexadécimale (valeur lisible et modifiable au clavier) et aperçu d'un
 * créneau du calendrier avec le texte noir ou blanc retenu par calcul de contraste (WCAG), comme sur /booking.
 */
function ServiceColorField({ color, serviceName, error, describedBy, onChange }: ServiceColorFieldProps) {
    const valid = isHexColor(color.trim())
    const preview = valid ? normalizeHexColor(color) : null
    const text = preview ? readableTextColor(preview) : null

    return (
        <fieldset className="space-y-2">
            <legend className="text-sm font-medium text-gray-300">Couleur dans le calendrier</legend>
            <div className="flex flex-wrap items-center gap-3">
                <Label htmlFor="service-color-picker" className="sr-only">
                    Choisir la couleur
                </Label>
                <input
                    id="service-color-picker"
                    type="color"
                    // Le sélecteur natif n'accepte que "#rrggbb" en minuscules
                    value={(preview ?? DEFAULT_SERVICE_COLOR).toLowerCase()}
                    onChange={(e) => onChange(normalizeHexColor(e.target.value))}
                    className="h-9 w-14 cursor-pointer rounded-md border border-gray-600 bg-gray-800/50 p-1 focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-yellow-400/50"
                />
                <div className="space-y-1">
                    <Label htmlFor="service-color" className="sr-only">
                        Code hexadécimal de la couleur
                    </Label>
                    <Input
                        id="service-color"
                        value={color}
                        onChange={(e) => onChange(e.target.value)}
                        onBlur={() => valid && onChange(normalizeHexColor(color))}
                        maxLength={7}
                        autoComplete="off"
                        spellCheck={false}
                        placeholder="#RRGGBB"
                        aria-invalid={error ? true : undefined}
                        aria-describedby={describedBy}
                        className={cn(inputClass, "w-32 font-mono uppercase")}
                    />
                </div>
                {preview && text && (
                    <div
                        aria-hidden="true"
                        className="rounded px-2 py-1 text-xs font-medium"
                        style={{ backgroundColor: preview, color: text, border: `1px solid ${preview}` }}
                    >
                        Réservé · {serviceName || "Service"}
                    </div>
                )}
            </div>
            <p id="service-color-hint" className="text-xs text-gray-500">
                {preview && text
                    ? `Aperçu d'un créneau : texte ${text === WHITE ? "blanc" : "noir"}, contraste ${formatContrastRatio(contrastRatio(preview, text))}. Préférez une couleur claire, lisible sur le fond sombre du calendrier.`
                    : "Format #RRGGBB, par exemple #38BDF8."}
            </p>
            {error && (
                <p id="service-color-error" className="text-sm text-red-300">
                    {error}
                </p>
            )}
        </fieldset>
    )
}
