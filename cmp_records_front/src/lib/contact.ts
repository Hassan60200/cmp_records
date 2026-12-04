// Sujets du formulaire de contact : le code est envoyé tel quel à POST /api/contact
// et renvoyé par GET /admin/messages (champ `subject`).

export const CONTACT_SUBJECTS = [
    { value: "booking", label: "Réservation de studio" },
    { value: "pricing", label: "Tarifs et devis" },
    { value: "services", label: "Informations sur nos services" },
    { value: "collaboration", label: "Collaboration artistique" },
    { value: "technical", label: "Support technique" },
    { value: "other", label: "Autre" },
] as const

export type ContactSubject = (typeof CONTACT_SUBJECTS)[number]["value"]

/** Libellé français d'un code de sujet (le code brut si inconnu). */
export const getContactSubjectLabel = (subject: string): string =>
    CONTACT_SUBJECTS.find((s) => s.value === subject)?.label ?? subject
