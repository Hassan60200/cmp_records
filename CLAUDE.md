# CMP Records

Application de réservation de créneaux pour un studio d'enregistrement (CMP Records).
Trois services, définis dans `ServiceType` / `ServiceCatalog` : Enregistrement (`recording`), Mixage & Mastering (`mixing`), Production (`production`).

Monorepo :

| Dossier | Stack |
|---|---|
| `cmp_records_back/` | Symfony 7.3, PHP ≥ 8.2, API Platform, Doctrine ORM 3, MySQL 8, Lexik JWT, Messenger, Mailer, PHPUnit 11 |
| `cmp_records_front/` | Next.js 15 (App Router, Turbopack), React 19, TypeScript, Tailwind 4, shadcn/ui (new-york), FullCalendar, chart.js |

Chaque sous-projet a son propre `CLAUDE.md` avec les détails. Lis-le avant de travailler dedans.

## Lancer le projet avec Docker

Prérequis : Docker Desktop et `make`. Tout tourne dans des conteneurs (`docker-compose.yml`) : `php` (PHP 8.3 + Composer), `database` (MySQL 8), `front` (Node 22).

```bash
make start        # 1re fois : conteneurs, composer install, clés JWT, base, migrations
make up / down    # démarrer / arrêter
make test         # PHPUnit (crée la base de test si besoin)
make lint-front   # lint du front ; make typecheck-front pour les types
make help         # toutes les commandes
```

- Back : http://localhost:8000 (HTTP, serveur PHP intégré). Front : http://localhost:3000 (`NEXT_PUBLIC_API_URL` = http://localhost:8000).
- MySQL : `localhost:3307` depuis Windows (root / `root`, valeur factice). Dans les conteneurs, `DATABASE_URL` est fourni par `docker-compose.yml` et passe avant les fichiers `.env`.
- E-mails : capturés par Mailpit, visibles sur http://localhost:8025 (aucun e-mail ne sort réellement).
- Commande Symfony : `docker compose exec php php bin/console <commande>`.
- `cmp_records_back/var/` (cache, logs) est dans un volume Docker : les logs se lisent avec `docker compose exec php tail -f var/log/dev.log`. Pour un environnement nettement plus rapide sous Windows, cloner le dépôt dans WSL2 plutôt que sous `C:\`.

## Fonctionnel

- Client : inscription, login JWT, mot de passe oublié/reset par e-mail, réservation d'un créneau (calendrier, pas de 30 min), profil avec ses réservations, formulaire de contact.
- Admin : réservations, utilisateurs, paiements, messages, graphiques.
- E-mail de confirmation après réservation.
- Annulation par l'admin (`DELETE /api/bookings/{id}`, bouton dans `admin/bookings`) : e-mail d'annulation au client si la séance n'a pas commencé (`DeleteBookingHandler` → `BookingNotifierInterface::bookingCancelled`).

## État du projet (à connaître avant toute tâche)

- **Back en architecture hexagonale/DDD** (branche `refactor/ddd-hexagonal`) : contextes `Booking` et `User` (+ `Shared`), chacun en Domain / Application / Infrastructure ; plus de code MVC dans `src/`. Contrat HTTP inchangé pour le front. Voir `cmp_records_back/CLAUDE.md`. Migration `Version20261126120000` (ajout de `booking.uuid`, additive) à jouer en dev.
- **Sécurité** (branche `fix/security-auth`) : JWT vérifié par le firewall, `ROLE_ADMIN` sur `/admin`, JWT exigé sur `/api` sauf login, inscription, `GET /api/booking/services` et `GET /api/booking/slots`, droits propriétaire/admin sur `User` et `Booking`. Reste à faire (voir l'audit) : rate limiting, verrou contre deux réservations simultanées du même créneau, nouveau JWT après changement d'e-mail (le token porte l'e-mail), secrets à sortir de `.env`, token de reset à hasher, JWT hors `localStorage`, mise à jour Next.js/React et Symfony.
- **Chevauchement** : contrôlé par `CreateBookingHandler` (`BookingRepositoryInterface::isSlotTaken`, 409), sans verrou contre deux requêtes simultanées.
- Front : `/api/contact` appelé mais inexistant côté back ; pages admin `payments`, `messages`, `charts` sur données simulées.
- Tests : tests fonctionnels d'authentification, de droits et des parcours User/Booking dans `tests/Functionnal/` ; tests unitaires du domaine dans `tests/Unit/`.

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
