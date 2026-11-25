# CMP Records

Application de réservation de créneaux pour un studio d'enregistrement (CMP Records).
Trois services, définis dans `ServiceType` / `ServiceCatalog` : Enregistrement (`recording`), Mixage & Mastering (`mixing`), Production (`production`).

Monorepo :

| Dossier | Stack |
|---|---|
| `cmp_records_back/` | Symfony 7.3, PHP ≥ 8.2, API Platform, Doctrine ORM 3, MySQL 8, Lexik JWT, Messenger, Mailer, PHPUnit 11 |
| `cmp_records_front/` | Next.js 15 (App Router, Turbopack), React 19, TypeScript, Tailwind 4, shadcn/ui (new-york), FullCalendar, chart.js |

Chaque sous-projet a son propre `CLAUDE.md` avec les détails. Lis-le avant de travailler dedans.

## Fonctionnel

- Client : inscription, login JWT, mot de passe oublié/reset par e-mail, réservation d'un créneau (calendrier, pas de 30 min), profil avec ses réservations, formulaire de contact.
- Admin : réservations, utilisateurs, paiements, messages, graphiques.
- E-mail de confirmation après réservation.

## État du projet (à connaître avant toute tâche)

- **Migration MVC → Hexagonal/DDD en cours, côté back uniquement.** Le contexte `Booking` a un Domain et une Application, mais aucune Infrastructure, et ni l'agrégat ni le handler ne sont branchés : l'API passe toujours par l'ancien `App\Service\BookingService`. Seul l'enum `ServiceType` est déjà partagé avec le legacy.
- **Sécurité incomplète** : pas d'authenticator JWT dans le firewall `main`, règle `^/admin` commentée, opérations API Platform `Patch`/`Delete` non protégées.
- **Pas de contrôle de chevauchement** dans le code legacy (seul `CreateBookingHandler` vérifie `isSlotTaken`).
- Front : URL `https://localhost:8000` en dur dans ~10 fichiers ; `/api/contact` appelé mais inexistant côté back ; pages admin `payments`, `messages`, `charts` sur données simulées.
- Tests : 2 tests fonctionnels seulement (`tests/Functionnal/`), aucun test unitaire du domaine.

## Conventions générales

- Langue : code et noms en anglais, messages utilisateurs et commentaires métier en français.
- Petits changements ciblés ; ne pas mélanger refacto et nouvelle fonctionnalité dans un même commit.
- Une branche par sujet (`feat/…`, `fix/…`, `refactor/…`, `chore/…`), PR vers `master`.
- Ne jamais commiter de secret : les vraies valeurs vont dans `.env.local` (ignoré) ; `.env`, `.env.dev` et `.env.test` sont commités et ne doivent contenir que des valeurs factices. Les clés JWT `config/jwt/*.pem` sont ignorées.

## Agents disponibles (`.claude/agents/`)

| Agent | Quand l'utiliser |
|---|---|
| `symfony-ddd` | Toute tâche back : migration d'un contexte vers l'hexagonal, nouvelle fonctionnalité, Doctrine, API Platform |
| `nextjs-front` | Toute tâche front : pages, composants shadcn, hooks, appels API |
| `test-writer` | Écrire ou réparer des tests (unitaires domaine, fonctionnels API, front) |
| `security-auditor` | Auth JWT, droits d'accès, validation des entrées, secrets |
| `code-reviewer` | Relire un diff avant commit/PR (lecture seule) |
