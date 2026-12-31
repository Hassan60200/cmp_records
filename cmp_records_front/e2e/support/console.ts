import { execSync } from "node:child_process"
import path from "node:path"
import { CONSOLE_COMMAND } from "./env"

/** Racine du dépôt (docker-compose.yml) : les commandes du back y sont lancées. */
const REPO_ROOT = path.resolve(__dirname, "../../..")

/**
 * Exécute `bin/console <args>` dans le back E2E et renvoie sa sortie ; `input` est passé sur l'entrée standard.
 * Échec (code non nul) → exception avec la sortie de la commande.
 */
export function runConsole(args: string, input?: string): string {
    try {
        return execSync(`${CONSOLE_COMMAND} ${args}`, {
            cwd: REPO_ROOT,
            input,
            encoding: "utf8",
            stdio: ["pipe", "pipe", "pipe"],
            timeout: 120_000,
        })
    } catch (error) {
        const failure = error as { stdout?: string; stderr?: string }
        throw new Error(`bin/console ${args} a échoué :\n${failure.stdout ?? ""}${failure.stderr ?? ""}`)
    }
}
