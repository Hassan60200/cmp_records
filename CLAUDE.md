# CMP Records

Application de réservation de créneaux pour un studio d'enregistrement (CMP Records).
Trois services, définis dans `ServiceType` / `ServiceCatalog` : Enregistrement (`recording`), Mixage & Mastering (`mixing`), Production (`production`).

Monorepo :

| Dossier | Stack |
|---|---|
| `cmp_records_back/` | Symfony 7.3, PHP ≥ 8.2, API Platform, Doctrine ORM 3, MySQL 8, Lexik JWT, Messenger, Mailer, PHPUnit 11 |
| `cmp_records_front/` | Next.js 16 (App Router, Turbopack), React 19, TypeScript, Tailwind 4, shadcn/ui (new-york), FullCalendar, chart.js |

Chaque sous-projet a son propre `CLAUDE.md` avec les détails. Lis-le avant de travailler dedans.

## Lancer le projet avec Docker

Prérequis : Docker Desktop et `make`. Tout tourne dans des conteneurs (`docker-compose.yml`) : `php` (PHP 8.3 + Composer), `worker` (même image que `php` : worker Messenger des tâches planifiées), `database` (MySQL 8), `front` (Node 22).

```bash
make start        # 1re fois : conteneurs, composer install, clés JWT, base, migrations
make up / down    # démarrer / arrêter
make worker-logs  # logs du worker (tâches planifiées : rappels de la veille)
make test         # PHPUnit (crée la base de test si besoin)
make lint-front   # lint du front ; make typecheck-front pour les types
make help         # toutes les commandes
```

- Back : http://localhost:8000 (HTTP, serveur PHP intégré). Front : http://localhost:3000 (`NEXT_PUBLIC_API_URL` = http://localhost:8000).
- MySQL : `localhost:3307` depuis Windows (root / `root`, valeur factice). Dans les conteneurs, `DATABASE_URL` est fourni par `docker-compose.yml` et passe avant les fichiers `.env`.
- E-mails : capturés par Mailpit, visibles sur http://localhost:8025 (aucun e-mail ne sort réellement).
- Worker : le service `worker` lance `messenger:consume scheduler_booking_reminders` (Symfony Scheduler) avec `--time-limit=3600 --memory-limit=128M` et `restart: unless-stopped` (relancé par Docker, ce qui recharge aussi le code). Logs : `make worker-logs`. Envoi manuel des rappels : `docker compose exec php php bin/console app:booking:send-reminders` (`--dry-run` pour simuler).
- Commande Symfony : `docker compose exec php php bin/console <commande>`.
- Secrets : `.env` ne contient que des valeurs factices (`APP_SECRET`, `JWT_PASSPHRASE` = `change_me_in_env_local`). Les vraies valeurs vont dans `cmp_records_back/.env.local` (ignoré). Après tout changement de `JWT_PASSPHRASE`, régénérer les clés : `docker compose exec php php bin/console lexik:jwt:generate-keypair --overwrite` (les JWT déjà émis deviennent invalides : reconnexion nécessaire). Ne pas mettre `APP_SECRET` dans `.env.dev` : ce fichier est chargé après `.env.local` et écraserait la vraie valeur.
- `cmp_records_back/var/` (cache, logs) est dans un volume Docker : les logs se lisent avec `docker compose exec php tail -f var/log/dev.log`. Pour un environnement nettement plus rapide sous Windows, cloner le dépôt dans WSL2 plutôt que sous `C:\`.

## Fonctionnel

- Client : inscription, login JWT, mot de passe oublié/reset par e-mail, réservation d'un créneau (calendrier, pas de 30 min), profil avec ses réservations, formulaire de contact.
- Admin : réservations, utilisateurs, paiements, messages, graphiques.
- E-mail de confirmation après réservation.
- Rappel par e-mail la veille de la séance : chaque jour à 18:00 (heure de Paris, `BOOKING_REMINDER_CRON`), les clients dont la séance commence le lendemain (de 00:00 à minuit, heure de Paris) reçoivent un rappel, une seule fois par réservation (`booking.reminder_sent_at`).
- Statut des réservations (`confirmed`, `cancelled`, `pending` réservé au futur acompte Stripe), exposé dans le profil et l'admin ; une annulation est logique (la réservation reste, avec sa date d'annulation) et libère le créneau.
- Horaires d'ouverture par jour de la semaine (défaut 09:00-22:00 tous les jours) et fermetures exceptionnelles (période ou journées entières, motif), gérés par l'admin (`/admin/opening-hours`, `/admin/closures`) ; une réservation hors horaires, sur un jour fermé, sur une fermeture ou hors de la grille de 30 min est refusée (400, message en français) ; le calendrier public lit `GET /api/booking/availability`.
- Annulation par le client (`POST /api/bookings/{id}/cancel`) : seulement sa réservation, au plus tard 48 h avant le début (sinon 409) ; e-mail de confirmation d'annulation.
- Annulation par l'admin (`DELETE /api/bookings/{id}`, bouton dans `admin/bookings`) : annulation logique (204, 409 si déjà annulée), e-mail d'annulation au client si la séance n'a pas commencé (`CancelBookingByAdminHandler` → `BookingNotifierInterface::bookingCancelled`).

## État du projet (à connaître avant toute tâche)

- **Back en architecture hexagonale/DDD** (branche `refactor/ddd-hexagonal`) : contextes `Booking`, `User`, `Contact` et `Reporting` (lecture seule) (+ `Shared`), chacun en Domain / Application / Infrastructure ; plus de code MVC dans `src/`. Contrat HTTP inchangé pour le front. Voir `cmp_records_back/CLAUDE.md`. Migration `Version20261126120000` (ajout de `booking.uuid`, additive) à jouer en dev.
- **Sécurité** (branche `fix/security-auth`) : JWT vérifié par le firewall, `ROLE_ADMIN` sur `/admin`, JWT exigé sur `/api` sauf login, inscription, `GET /api/booking/services` et `GET /api/booking/slots`, droits propriétaire/admin sur `User` et `Booking`.
- **Durcissement** (branche `fix/security-hardening`) : rate limiting (429 + `Retry-After`) sur login, inscription, mot de passe oublié et création de réservation (`config/packages/rate_limiter.yaml`, `RateLimitSubscriber`) ; token de reset stocké en SHA-256 (`users.reset_token_hash`, migration `Version20261126232149`, qui invalide les demandes en cours) ; secrets factices dans `.env*`. Reste à faire : nouveau JWT après changement d'e-mail (le token porte l'e-mail), rotation des anciens secrets restés dans l'historique git, mise à jour Symfony, `trusted_proxies` si l'API passe derrière un reverse proxy (sinon le rate limiting par IP voit l'IP du proxy).
- **JWT hors `localStorage` / en cookie** (branche `fix/jwt-cookie`, back et front faits) : `POST /api/login` pose le JWT dans le cookie `BEARER` (HttpOnly, Secure, SameSite=Lax, Path=/, durée = `token_ttl` 1 h) et ne le renvoie plus dans le JSON (`{user: {...}}` seul) ; le firewall lit l'en-tête `Authorization: Bearer` (tests, outils) puis le cookie ; `POST /api/logout` (public, 204) supprime le cookie, même avec un token expiré ; un token périmé est ignoré sur les routes publiques (`JwtAuthenticator`). CORS avec credentials, origine exacte `CORS_ALLOW_ORIGIN` (une seule, jamais `*`). Anti-CSRF par l'en-tête `Origin` (`OriginCheckSubscriber`) sur POST/PUT/PATCH/DELETE, routes publiques comprises : origine étrangère → 403 `{"message"}` ; sans `Origin`, accepté sauf si la requête s'authentifie par le seul cookie (repli sur le `Referer`). Hypothèse : front et API sur le **même site** (même domaine enregistrable, ex. `www.` et `api.` d'un même domaine ; `localhost:3000` / `localhost:8000` en dev), sinon SameSite=Lax bloque le cookie. `JWT_COOKIE_SECURE` (défaut 1, forcé en prod) : 0 dans `.env.local` seulement pour Safari en HTTP local. Front : plus aucun token stocké ni lu (seul `userId` reste en `localStorage`, anciennes clés `jwt` / `token` / `email` purgées au chargement), `apiFetch` envoie toujours `credentials: "include"` (tous les appels passent par lui), état de connexion par `GET /api/users/{id}` (200 / 401), déconnexion par `POST /api/logout` puis état local vidé même en cas d'échec, 401 sur une route protégée → état vidé et redirection vers `/login` (pas sur les routes publiques, `auth: false`) ; rien à ajouter pour la CSRF (le navigateur pose `Origin`) ; `jwt-decode` retiré. Pas de refresh token (reconnexion au bout d'1 h).
- **Chevauchement** : contrôlé par `CreateBookingHandler` (`BookingRepositoryInterface::isSlotTaken`, 409) sous verrou : vérification + insertion dans une transaction protégée par un verrou nommé MySQL (`BookingSlotLockInterface` → `MysqlBookingSlotLock`, `GET_LOCK`). Deux demandes simultanées sont sérialisées, la seconde reçoit 409 ; verrou non obtenu en 5 s → 503.
- **Contact** (branche `feat/contact-messages`) : contexte `Contact` (agrégat `ContactMessage`, id UUID, table `contact_message`, migration `Version20261204211956` additive à jouer en dev). `POST /api/contact` public (201, 400 `{message, error}`, limité à 5 / h par IP → 429), e-mail de notification au studio (`ContactNotifierInterface` → `MailerContactNotifier`, destinataire `APP_CONTACT_EMAIL`, échec d'envoi journalisé sans faire échouer la requête) ; `GET /admin/messages` (plus récents d'abord) et `PATCH /admin/messages/{id}` (`{"read": bool}`), `ROLE_ADMIN`.
- **Rappel de la veille** (branche `feat/booking-reminder`) : cas d'usage `SendBookingReminders` (contexte Booking), commande `app:booking:send-reminders [--dry-run]`, planifié par Symfony Scheduler (`BookingReminderSchedule`, schedule `booking_reminders`, cron `BOOKING_REMINDER_CRON`, défaut `0 18 * * *` Europe/Paris) et consommé par le conteneur `worker`. Migration `Version20261204220301` (ajout de `booking.reminder_sent_at`, additive) à jouer en dev. Un envoi en échec est journalisé, non marqué, et retenté au passage suivant (s'il a lieu avant la séance). Pas de verrou : une exécution manuelle de la commande pendant le passage du worker pourrait envoyer un doublon.
- **Statut / annulation** (branche `feat/booking-status`) : `BookingStatus` + `Booking::cancelByCustomer` / `cancelByAdmin`, route `POST /api/bookings/{id}/cancel`, `DELETE /api/bookings/{id}` devenu une annulation logique. Migration `Version20261205122613` (ajout de `booking.status` = `confirmed` pour l'existant et `booking.cancelled_at`, additive) à jouer en dev. Front : badge de statut dans `account/bookings` (ex-`profile`) et `admin/bookings`, bouton « Annuler » dans l'espace client (affiché si non annulée et à 48 h ou plus, `AlertDialog`, message 409 du back affiché), filtre par statut et compteur « Annulées » dans `admin/bookings` (bouton d'annulation masqué pour une réservation annulée ou passée).
- **Statistiques admin** (branche `feat/admin-dashboard`) : `GET /admin/stats?from=YYYY-MM-DD&to=YYYY-MM-DD` (`ROLE_ADMIN`, défaut : 6 mois calendaires, mois courant inclus et entier ; plage max 1 an, sinon 400), contexte `Reporting` (Query + read model DBAL, aucun agrégat chargé). Totaux, détail par mois (mois vides à 0), répartition par service, 5 prochaines réservations confirmées, créneaux les plus demandés ; réservations rattachées à la date de séance (annulées comprises), fuseau Europe/Paris, `revenue: null` en attendant des prix. Ajoute `users.created_at` (migration `Version20261205131405`, additive, à jouer en dev ; NULL pour les comptes existants, jamais comptés comme nouveaux clients). Règles détaillées dans `cmp_records_back/CLAUDE.md`. Front : tableau de bord sur `/admin` (`useAdminStats`).
- **Horaires et fermetures** (branche `feat/studio-availability`, back seulement) : contexte Booking, `BookableSlotPolicy` appliquée par `CreateBookingHandler`, `GET /api/booking/availability` (public, 3 mois max), admin `GET/PUT /admin/opening-hours`, `GET/POST/DELETE /admin/closures` (la création renvoie les réservations confirmées touchées, sans les annuler). Pas de séance à cheval sur minuit. Migration `Version20261207125258` (tables `opening_hours` avec horaires par défaut et `studio_closure`, additive) à jouer en dev. Front à adapter : créneaux proposés (aujourd'hui 08:00-20:00 codés en dur dans `useBooking`, 08:00-08:30 désormais refusés) et calendrier à construire depuis `/api/booking/availability`, pages admin horaires / fermetures à créer. Détails dans `cmp_records_back/CLAUDE.md`.
- **Next.js 16** (branche `chore/next-16`) : front passé de Next.js 15.5 à 16.5 (React 19.3) ; `npm run lint` = CLI ESLint (`next lint` supprimé), Turbopack par défaut, override postcss retiré. Détails dans `cmp_records_front/CLAUDE.md`.
- Front : `contact` envoie le formulaire à `POST /api/contact` (`useContactForm`) et `admin/messages` lit `GET /admin/messages` avec bascule lu / non lu (`PATCH`) et compteur de non lus (`useAdminMessages`) ; `/admin` (accueil de l'espace admin, ex-`admin/charts` qui y redirige) lit `GET /admin/stats` (`useAdminStats`, sélecteur 3 / 6 / 12 mois) ; `booking` lit `GET /api/booking/availability` (plus d'horaires codés en dur : jours fermés et fermetures grisés et non sélectionnables, motifs affichés, heures proposées limitées aux horaires du jour) et `admin/availability` gère horaires et fermetures (`useStudioSchedule`, annulation des réservations concernées) ; page admin `payments` en état vide (pas encore d'endpoint de paiement). Espace admin en back-office (branche `feat/admin-shell`) : barre latérale groupée avec compteurs (messages non lus, réservations du jour, via `GET /admin/stats?from=<jour>&to=<jour>`), en-tête avec fil d'Ariane et titre (détails dans `cmp_records_front/CLAUDE.md`). Cadre public (branche `feat/public-shell`) : navbar, pied de page et bandeau déplacés de `src/app/components/*/page.tsx` (qui étaient des routes) vers `src/components/layout/` ; navbar sticky avec bouton « Réserver », lien actif (`aria-current`), menu « Mon compte » (Mes réservations, Mon profil, Sécurité, Espace admin si admin ou modérateur, Déconnexion) et tiroir `Sheet` sur mobile ; espace client `/account/{bookings,profile,security}` (garde client → `/login`, navigation latérale, navbar et pied de page publics conservés), `/profile` → `/account/profile` et `/account` → `/account/bookings` (307) ; « Ajouter à mon agenda » génère un `.ics` dans le navigateur (`src/lib/ics.ts`) ; changement de mot de passe connecté **absent du back** (section « bientôt disponible » avec lien vers « mot de passe oublié ») ; page 404 aux couleurs du site, pages légales provisoires `/mentions-legales` et `/confidentialite` (noindex) liées dans le pied de page ; titre et description sur chaque page publique (modèle `%s | CMP Records`).
- Tests : tests fonctionnels d'authentification, de droits et des parcours User/Booking/Contact, de la commande de rappel et des statistiques admin dans `tests/Functionnal/` ; tests unitaires du domaine dans `tests/Unit/`.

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
