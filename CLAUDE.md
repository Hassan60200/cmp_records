# CMP Records

Application de réservation de créneaux pour un studio d'enregistrement (CMP Records).
Services gérés en base (table `service`, administrables) : au départ Enregistrement (`recording`), Mixage & Mastering (`mixing`), Production (`production`), sans tarif (« à définir »).

Monorepo :

| Dossier | Stack |
|---|---|
| `cmp_records_back/` | Symfony 7.3, PHP ≥ 8.2, API Platform, Doctrine ORM 3, MySQL 8, Lexik JWT, Messenger, Mailer, PHPUnit 11 |
| `cmp_records_front/` | Next.js 16 (App Router, Turbopack), React 19, TypeScript, Tailwind 4, shadcn/ui (new-york), FullCalendar, chart.js |

Chaque sous-projet a son propre `CLAUDE.md` avec les détails. Lis-le avant de travailler dedans.

## Lancer le projet avec Docker

Prérequis : Docker Desktop et `make`. Tout tourne dans des conteneurs (`docker-compose.yml`) : `php` (PHP 8.3 + Composer), `worker` (même image que `php` : worker Messenger des tâches planifiées), `database` (MySQL 8), `mailer` (Mailpit), `front` (Node 22).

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

- Visiteur : accueil, réservation (calendrier public), contact, pages légales (`/mentions-legales`, `/confidentialite`, `/cgv`), inscription (e-mail de bienvenue), connexion, mot de passe oublié / réinitialisation par e-mail.
- Client connecté : réservation d'une séance (grille de 30 min, dans les horaires d'ouverture, hors fermetures, durée minimale du service ; prix horaire et estimation affichés, prix figé à la création), e-mail de confirmation, rappel la veille, espace client `/account` (réservations à venir et passées, annulation au plus tard 48 h avant, « Ajouter à mon agenda » en `.ics`, profil, sécurité : changement de mot de passe, export de ses données, suppression du compte).
- Admin (`ROLE_ADMIN`) : back-office `/admin` avec tableau de bord (statistiques, chiffre d'affaires), réservations (annulation), disponibilités (horaires et fermetures), services et tarifs (`/admin/services`), utilisateurs (liste), messages de contact (lu / non lu) ; paiements en état vide (aucun paiement en ligne pour l'instant).

## État du projet (à connaître avant toute tâche)

Détails, routes et règles complètes : `cmp_records_back/CLAUDE.md` et `cmp_records_front/CLAUDE.md`. Toutes les migrations de `cmp_records_back/migrations/` sont non destructives (la dernière, `Version20261208120000`, crée la table `service` et rattache les réservations existantes en conservant l'ancienne colonne `booking.service`) : `make migrate` (ou `make start`) met une base de dev à jour.

### Back : architecture

- Hexagonale / DDD, plus aucun code MVC dans `src/` : contextes `Booking`, `User`, `Contact`, `Reporting` (lecture seule, statistiques) et `Shared`, chacun en Domain / Application / Infrastructure. Handlers appelés directement par les contrôleurs, State Providers API Platform et commandes console (pas de bus, sauf le Scheduler des rappels). Mapping Doctrine en XML.
- Heures de séance, horaires et fermetures : heures **murales Europe/Paris** stockées sans fuseau ; heure courante par `StudioClock`.
- Événements du domaine (ids et dates seulement) publiés après enregistrement : `UserPasswordChanged`, `UserAccountDeleted` (journal de sécurité).

### Sécurité et authentification

- JWT (Lexik, 1 h, pas de refresh token) posé par `POST /api/login` dans le cookie `BEARER` (HttpOnly, Secure, SameSite=Lax, Path=/), jamais renvoyé dans le JSON ; le firewall lit l'en-tête `Authorization: Bearer` (tests, outils) puis le cookie. `POST /api/logout` (public, 204) supprime le cookie, même avec un token expiré ; un token périmé est ignoré sur les routes publiques. `JWT_COOKIE_SECURE=0` dans `.env.local` seulement pour Safari en HTTP local.
- Routes publiques : `POST /api/login`, `POST /api/registration`, `POST /api/logout`, `POST /forgot/password`, `POST /reset/password`, `GET /verify/{token}`, `GET /api/booking/{services,slots,availability}`, `POST /api/contact`. `/admin/*` exige `ROLE_ADMIN` ; tout le reste de `/api` exige un JWT. Droits propriétaire / admin sur `User` et `Booking`.
- Hypothèse : front et API sur le **même site** (même domaine enregistrable ; `localhost:3000` / `localhost:8000` en dev), sinon SameSite=Lax bloque le cookie. CORS avec credentials, origine exacte `CORS_ALLOW_ORIGIN` (une seule, jamais `*`) ; `Content-Disposition` n'est pas dans `expose_headers`.
- Anti-CSRF par l'en-tête `Origin` (`OriginCheckSubscriber`) sur POST/PUT/PATCH/DELETE, routes publiques comprises : origine étrangère → 403 ; sans `Origin`, accepté sauf si la requête s'authentifie par le seul cookie (repli sur le `Referer`).
- Rate limiting (429 + `Retry-After`, `config/packages/rate_limiter.yaml`, `RateLimitSubscriber`) : login, inscription, mot de passe oublié, création de réservation, contact, `PATCH /api/me/password` et `DELETE /api/me` (compteur partagé, 5 / 15 min par utilisateur).
- Réinitialisation du mot de passe : jeton de 256 bits envoyé par e-mail, seule son empreinte SHA-256 est stockée (`users.reset_token_hash`), valable 1 h, usage unique.
- Front : aucun token stocké ni lu (seul `userId` en `localStorage`) ; `apiFetch` envoie toujours `credentials: "include"` ; un 401 sur une route protégée vide l'état et redirige vers `/login`.
- Reste à faire : nouveau JWT après changement d'e-mail (le token porte l'e-mail), révocation des JWT émis avant un changement de mot de passe (valables jusqu'à 1 h), règles de robustesse du mot de passe (le back n'exige qu'un mot de passe non vide), vérification de l'e-mail à l'inscription, rotation des anciens secrets restés dans l'historique git, `trusted_proxies` si l'API passe derrière un reverse proxy (sinon le rate limiting par IP voit l'IP du proxy).

### Réservations (contexte Booking)

- Création (`POST /api/bookings`, client pris dans le JWT, `service` = slug ou ancien id numérique 1 / 2 / 3) par `CreateBookingHandler`, contrôles dans cet ordre, tous avant le verrou (400, message en français) : service inconnu, créneau passé, service désactivé, durée inférieure à la durée minimale du service, puis `BookableSlotPolicy` (hors grille de 30 min, séance à cheval sur minuit, jour fermé, hors horaires, sur une fermeture) ; ensuite contrôle du chevauchement (`isSlotTaken`, 409) et insertion sous un verrou nommé MySQL (`GET_LOCK`, 503 si non obtenu en 5 s). E-mail de confirmation (avec le prix s'il est connu).
- Services (agrégat `Service`, table `service`, id UUID) : slug stable (jamais modifié), nom, description, prix horaire TTC en centimes (**null = sans tarif / « à définir »**, distinct de 0 = gratuit), durée minimale (multiple de 30 min, défaut 30), actif / inactif, ordre d'affichage. Les 3 services historiques sont sans tarif. Un service inactif n'est plus proposé ni réservable mais reste affiché dans les réservations existantes et les statistiques.
- Prix figé : à la création, la réservation enregistre le prix horaire appliqué et le prix de la séance (`booking.hourly_price_cents`, `booking.price_cents`) = prix horaire × durée / 60, arrondi au centime demi vers le haut, en entiers. Service sans tarif : réservable normalement, prix figé null (exclu du chiffre d'affaires ; le futur paiement en ligne devra être impossible tant que le prix est null). Un changement de tarif ne modifie jamais les réservations existantes. Réservations antérieures aux tarifs : prix figé null.
- Admin services (`ROLE_ADMIN`) : `GET /admin/services` (tous, avec nombre de réservations), `POST /admin/services` (slug fourni ou déduit du nom, unique, 409 sinon), `PATCH /admin/services/{id}` (nom, description, prix nullable, durée minimale, actif, ordre), `DELETE /admin/services/{id}` (supprime un service jamais réservé, sinon le **désactive**).
- Statut : `confirmed` (toute création), `cancelled` (état final), `pending` réservé au futur acompte Stripe (jamais produit). Annulation logique : la réservation reste avec `cancelled_at` et libère son créneau. Pas de suppression physique.
- Annulation par le client : `POST /api/bookings/{id}/cancel`, sa réservation seulement, au plus tard 48 h avant le début (sinon 409), e-mail de confirmation. Par l'admin : `DELETE /api/bookings/{id}` (204, 409 si déjà annulée), e-mail au client si la séance n'a pas commencé.
- Horaires d'ouverture par jour de la semaine (défaut 09:00-22:00 tous les jours, table `opening_hours`) et fermetures exceptionnelles (période ou journées entières, motif, table `studio_closure`) : `GET /api/booking/availability` (public, 3 mois max), admin `GET/PUT /admin/opening-hours`, `GET/POST/DELETE /admin/closures` (la création renvoie les réservations confirmées touchées, sans les annuler).
- `GET /api/booking/slots` : créneaux déjà pris (non annulés), sans donnée client. `GET /api/booking/services` : services actifs dans l'ordre d'affichage, avec `hourlyPriceCents` (null = sans tarif) et `minDurationMinutes` ; `id` = slug (à renvoyer dans `service` à la création).
- Rappel la veille : chaque jour à 18:00 heure de Paris (`BOOKING_REMINDER_CRON`), les séances du lendemain (00:00 à minuit, heure de Paris) reçoivent un rappel, une seule fois (`booking.reminder_sent_at`) ; Symfony Scheduler consommé par le conteneur `worker`, commande `app:booking:send-reminders [--dry-run]`. Un envoi en échec est journalisé et retenté au passage suivant. Pas de verrou entre deux exécutions simultanées.
- Front : `booking` construit le calendrier (FullCalendar) et les heures proposées depuis `/api/booking/availability` et `/api/booking/slots` (aucun horaire codé en dur) et lit les services dans `/api/booking/services` (aucun libellé ni prix codé en dur) : prix horaire (« Tarif à définir » si null, « Gratuit » si 0), durée minimale (heures de fin et sélection du calendrier limitées en conséquence), **estimation** du prix de la séance (même calcul entier que le back, `src/lib/money.ts`), prix figé renvoyé affiché après création. Listes de réservations (espace client, `admin/bookings`, conflits de fermeture, `.ics`) : nom réel du service (`service.label`), icône déduite du slug, prix figé. `admin/bookings` (filtre par statut, annulation) ; `admin/availability` (horaires, fermetures, annulation des réservations touchées) ; `admin/services` (liste, création, modification, activation, suppression ou désactivation ; prix saisi en euros, envoyé en centimes). Reste : grille tarifaire des CGV (`[À COMPLÉTER]`) ; textes marketing de l'accueil, du pied de page et de la page contact qui citent encore les 3 services historiques en dur.

### Comptes (contexte User)

- Inscription (`POST /api/registration`, rôle `ROLE_CUSTOMER`, e-mail de bienvenue), connexion, mot de passe oublié / réinitialisation, profil (`PATCH /api/user/{id}` : prénom, nom, téléphone côté front ; le back accepte aussi l'e-mail).
- Droits du client (utilisateur du JWT uniquement) : `PATCH /api/me/password` (mot de passe actuel requis, 400 s'il est incorrect, e-mail de confirmation, jeton de reset invalidé) ; `GET /api/me/export` (JSON : profil, réservations, messages de contact envoyés avec son e-mail) ; `DELETE /api/me` (mot de passe requis, 403 pour un admin) : séances à venir toutes annulées même à moins de 48 h (e-mails envoyés), messages de contact de son adresse supprimés, compte **anonymisé** (ligne conservée pour l'historique et les statistiques, connexion impossible, adresse réelle réutilisable), cookie supprimé.
- Admin : `GET /admin/users` (liste, comptes supprimés exclus). `DELETE /api/users/{id}` est une suppression physique, bloquée par la clé étrangère si le client a des réservations ; les boutons modifier / supprimer de `admin/users` ne sont pas branchés.
- Front : espace client `/account/{bookings,profile,security}` (garde → `/login`) ; `/profile` → `/account/profile` et `/account` → `/account/bookings` (307).

### Contact (contexte Contact)

- `POST /api/contact` (public, 5 / h par IP) : message enregistré (table `contact_message`, id UUID) et e-mail de notification au studio (`APP_CONTACT_EMAIL`, échec journalisé sans faire échouer la requête). Admin : `GET /admin/messages`, `PATCH /admin/messages/{id}` (`{"read": bool}`).

### Statistiques (contexte Reporting)

- `GET /admin/stats?from=&to=` (`ROLE_ADMIN`, défaut 6 mois calendaires mois courant inclus, plage max 1 an) : totaux, détail par mois, répartition par service, 5 prochaines réservations, créneaux les plus demandés, messages non lus. Read model SQL, aucun agrégat chargé ; réservations rattachées à la date de séance (annulées comprises) ; `users.created_at` NULL pour les comptes antérieurs (jamais comptés comme nouveaux clients).
- Chiffre d'affaires (totaux, par mois, par service) : somme des **prix figés** des réservations **confirmées** de la période, `revenueCents` (entier exact) et `revenue` (euros, 2 décimales, affichage) ; `unpricedBookings` = confirmées sans prix figé (« réservations sans tarif »), exclues du chiffre d'affaires. Une séance gratuite (prix 0) compte dans le chiffre d'affaires (0 €). Répartition par service : services actifs (à 0 si besoin) et services inactifs ayant des réservations confirmées sur la période.
- Front : tableau de bord sur `/admin` (`/admin/charts` y redirige) : chiffre d'affaires (formaté depuis `revenueCents`), « Réservations sans tarif », chiffre d'affaires par mois (graphique) et par service (noms réels, services inactifs signalés) ; compteurs de la barre latérale (non lus, réservations du jour).

### Front : cadre et pages

- Next.js 16.5 (React 19.3, Turbopack), `npm run lint` = CLI ESLint. Tous les appels réseau passent par `apiFetch` (`src/lib/api.ts`).
- Cadre public (`src/components/layout/`) : navbar sticky (bouton « Réserver », lien actif, menu « Mon compte », tiroir mobile), pied de page avec liens légaux, page 404. Back-office `/admin` : barre latérale groupée (Planning « bientôt »), en-tête avec fil d'Ariane ; navbar et pied de page publics masqués sous `/admin`.
- Metadata : modèle de titre `%s | CMP Records` ; `account/*`, `reset-password` et pages légales en `noindex`.
- Pages légales rédigées mais incomplètes : informations manquantes en `[À COMPLÉTER : …]`, points juridiques en `[À VALIDER : …]` (`grep -rn "À COMPLÉTER\|À VALIDER" cmp_records_front/src`), `noindex` tant qu'il en reste ; CGV applicables seulement au futur paiement en ligne. Case « J'ai lu la politique de confidentialité » obligatoire à l'inscription mais **non enregistrée** par le back. Toute nouvelle donnée personnelle, prestataire ou cookie doit être reporté dans `/confidentialite`.

### Tests et CI

- `make test` : tests fonctionnels de l'API dans `tests/Functionnal/` (authentification, cookie JWT, anti-CSRF, droits, rate limiting, parcours réservation / horaires / compte / contact, rappels, statistiques) et tests unitaires sans kernel dans `tests/Unit/<Contexte>/`. PHPStan niveau 5.
- CI (`.github/workflows/ci.yml`, push et PR sur `master` et `develop`) : back (PHP 8.3, MySQL 8, migrations, `doctrine:schema:validate`, PHPUnit, PHPStan) et front (Node 22, `npm audit --audit-level=high --omit=dev`, lint, types, build). Aucun test automatisé côté front.

## Conventions générales

- Langue : code et noms en anglais, messages utilisateurs et commentaires métier en français.
- Petits changements ciblés ; ne pas mélanger refacto et nouvelle fonctionnalité dans un même commit.
- Une branche par sujet (`feat/…`, `fix/…`, `refactor/…`, `chore/…`), créée depuis `develop`, PR vers `develop` ; `master` reçoit `develop` par PR.
- Ne jamais commiter de secret : les vraies valeurs vont dans `.env.local` (ignoré) ; `.env`, `.env.dev` et `.env.test` sont commités et ne doivent contenir que des valeurs factices. Les clés JWT `config/jwt/*.pem` sont ignorées.

## Agents disponibles (`.claude/agents/`)

| Agent | Quand l'utiliser |
|---|---|
| `symfony-ddd` | Toute tâche back : migration d'un contexte vers l'hexagonal, nouvelle fonctionnalité, Doctrine, API Platform |
| `nextjs-front` | Toute tâche front : pages, composants shadcn, hooks, appels API |
| `test-writer` | Écrire ou réparer des tests (unitaires domaine, fonctionnels API, front) |
| `security-auditor` | Auth JWT, droits d'accès, validation des entrées, secrets |
| `code-reviewer` | Relire un diff avant commit/PR (lecture seule) |
