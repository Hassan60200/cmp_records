import { expect, type APIRequestContext } from "@playwright/test"
import { MAILPIT_URL } from "./env"

interface MailpitSummary {
    ID: string
    Subject: string
}

export interface MailpitMessage {
    Subject: string
    Text: string
    HTML: string
}

/**
 * Attend (sans délai fixe : interrogation répétée de l'API de Mailpit) le dernier e-mail envoyé à `to` dont le sujet
 * contient `subject`, puis le renvoie. Mailpit est partagé avec la pile de dev : la recherche porte sur l'adresse
 * du destinataire, propre à chaque test, et rien n'est supprimé.
 */
export async function waitForEmail(request: APIRequestContext, to: string, subject: string): Promise<MailpitMessage> {
    let found: MailpitSummary | undefined
    await expect
        .poll(
            async () => {
                const response = await request.get(`${MAILPIT_URL}/api/v1/search`, { params: { query: `to:"${to}"` } })
                if (!response.ok()) return undefined
                const body = (await response.json()) as { messages: MailpitSummary[] }
                // Plus récents d'abord
                found = body.messages.find((message) => message.Subject.includes(subject))
                return found?.Subject
            },
            { message: `e-mail « ${subject} » à ${to} dans Mailpit`, timeout: 30_000 },
        )
        .toContain(subject)

    const response = await request.get(`${MAILPIT_URL}/api/v1/message/${found!.ID}`)
    expect(response.ok()).toBe(true)
    return (await response.json()) as MailpitMessage
}

/** Premier lien du texte de l'e-mail qui commence par `prefix`. */
export function findLink(message: MailpitMessage, prefix: string): string {
    const escaped = prefix.replace(/[.*+?^${}()|[\]\\]/g, "\\$&")
    const match = `${message.Text}\n${message.HTML}`.match(new RegExp(`${escaped}[^\\s"'<>]*`))
    expect(match, `lien ${prefix}… dans l'e-mail « ${message.Subject} »`).not.toBeNull()
    return match![0].replace(/&amp;/g, "&")
}
