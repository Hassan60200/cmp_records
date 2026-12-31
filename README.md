# CMP Records

[![CI](https://github.com/Hassan60200/cmp_records/actions/workflows/ci.yml/badge.svg?branch=develop)](https://github.com/Hassan60200/cmp_records/actions/workflows/ci.yml)

Application de réservation de créneaux pour **CMP Records**, un studio d'enregistrement. Les clients créent un compte et réservent une séance dans un calendrier. L'équipe du studio gère les réservations et les utilisateurs depuis un espace d'administration.

Le studio propose trois services :

| Service | Valeur API |
|---|---|
| Enregistrement | `recording` |
| Mixage & Mastering | `mixing` |
| Production | `production` |

## Sommaire

- [Fonctionnalités](#fonctionnalités)
- [Stack technique](#stack-technique)
- [Architecture du back](#architecture-du-back)
- [Démarrage rapide](#démarrage-rapide)
- [Commandes utiles](#commandes-utiles)
- [Tests et intégration continue](#tests-et-intégration-continue)
- [Sécurité](#sécurité)
- [Feuille de route](#feuille-de-route)

## Fonctionnalités

### Côté client

- Inscription (e-mail de bienvenue) et connexion par JWT.
- Mot de passe oublié : lien de réinitialisation envoyé par e-mail, valable 1 h et à usage unique.
- Réservation d'un créneau dans un calendrier (FullCalendar) par pas de 30 minutes, sur l'un des trois services. Un créneau qui chevauche une réservation existante est refusé.
- E-mail de confirmation après chaque réservation.
- Profil : informations personnelles modifiables et liste de ses réservations.
- Formulaire de contact (voir [Feuille de route](#feuille-de-route) : l'endpoint back n'existe pas encore).

### Côté administration

- Liste des réservations, avec annulation. Le client reçoit un e-mail d'annulation si la séance n'a pas encore commencé.
- Liste des utilisateurs, avec recherche. L'API expose déjà la suppression (`DELETE /api/users/{id}`), mais les boutons Modifier et Supprimer de la page ne sont pas encore branchés.
- Pages paiements, messages et graphiques : en attente de leur back (voir [Feuille de route](#feuille-de-route)).

## Stack technique

| Dossier | Rôle | Stack |
|---|---|---|
| [`cmp_records_back/`](cmp_records_back) | API | Symfony 8.2, PHP ≥ 8.4.1, API Platform 4, Doctrine ORM 3 / DBAL 4, MySQL 8, Lexik JWT, Mailer, Messenger, PHPUnit 11, PHPStan |
| [`cmp_records_front/`](cmp_records_front) | Interface | Next.js 16 (App Router, Turbopack), React 19, TypeScript, Tailwind CSS 4, shadcn/ui, FullCalendar, Chart.js |

En développement, tout tourne sous Docker Compose : `php` (PHP 8.4 + Composer), `database` (MySQL 8), `front` (Node 22) et `mailer` (Mailpit, qui capture les e-mails).

## Architecture du back

Le back suit une **architecture hexagonale / DDD**, découpée par contexte métier :

- **Booking** : réservations, créneaux, services, chevauchements.
- **User** : comptes, authentification, profil, mot de passe oublié.
- **Shared** : éléments communs aux contextes (identifiant `UserId`, limitation de débit).

Chaque contexte a trois couches :

| Couche | Contenu | Dépendances |
|---|---|---|
| **Domain** | Entités (`Booking`, `User`), value objects (`TimeSlot`, `Email`, `PhoneNumber`…), exceptions métier, interfaces de repository | PHP pur (seule exception : `Symfony\Component\Uid\Uuid`) |
| **Application** | Un cas d'usage = une Command ou une Query + un Handler (`CreateBooking`, `RegisterUser`, `ListUserBookings`…), ports (notifications, verrou, hachage de mot de passe) | Domain |
| **Infrastructure** | Doctrine (mapping XML, repositories), contrôleurs HTTP et ressources API Platform, envoi d'e-mails (Mailer + Twig), sécurité, traduction des exceptions en réponses HTTP | Domain, Application, Symfony |

```mermaid
flowchart LR
    Front["Front Next.js"] -->|"HTTP + JWT"| Http

    subgraph Infrastructure
        Http["Http<br/>contrôleurs, API Platform,<br/>subscribers d'exceptions"]
        Doctrine["Persistence/Doctrine<br/>repositories, mapping XML,<br/>verrou MySQL"]
        Mail["Notification<br/>Mailer + Twig"]
        Sec["Security<br/>JWT, hachage"]
    end

    subgraph Application
        Handlers["Commands / Queries<br/>+ Handlers"]
        Ports["Ports<br/>Notifier, SlotLock,<br/>PasswordHasher"]
    end

    subgraph Domain
        Model["Entités & value objects<br/>Booking, User, TimeSlot…"]
        Repos["Interfaces de repository"]
    end

    Http --> Handlers
    Handlers --> Model
    Handlers --> Repos
    Handlers --> Ports
    Doctrine -. implémente .-> Repos
    Doctrine -. implémente .-> Ports
    Mail -. implémente .-> Ports
    Sec -. implémente .-> Ports
    Doctrine --> DB[("MySQL 8")]
    Mail --> SMTP["SMTP<br/>(Mailpit en dev)"]
```

Les dépendances vont toujours vers le domaine : l'Infrastructure implémente les interfaces déclarées par le Domain et l'Application.

Quelques points de conception :

- **Chevauchement de créneaux** : `CreateBookingHandler` vérifie que le créneau est libre puis enregistre la réservation, dans une transaction protégée par un verrou nommé MySQL (`GET_LOCK`). Deux demandes simultanées sont traitées l'une après l'autre : la seconde reçoit **409**. Si le verrou n'est pas obtenu en 5 s, l'API répond **503**.
- **Exceptions métier** : elles étendent `\DomainException` et sont traduites en 400 / 404 / 409 par `BookingExceptionSubscriber` et `UserExceptionSubscriber`.
- **Persistance** : mapping Doctrine en XML, hors du domaine. Une réservation a un numéro (`booking.id`, entier, exposé sous la clé `"id"`) et une identité de domaine (`booking.uuid`, UUID v4).
- **E-mails** : envoyés par des adaptateurs (`MailerBookingNotifier`, `MailerUserNotifier`) derrière des ports de l'Application. Les templates sont dans `cmp_records_back/templates/emails/`.

Le détail de l'arborescence et des conventions se trouve dans [`cmp_records_back/CLAUDE.md`](cmp_records_back/CLAUDE.md).

## Démarrage rapide

Prérequis : Docker Desktop et `make`.

```bash
git clone git@github.com:Hassan60200/cmp_records.git
cd cmp_records
make start
```

`make start` démarre les conteneurs, installe les dépendances Composer, génère les clés JWT, crée la base et joue les migrations.

| Service | URL |
|---|---|
| Front | http://localhost:3000 |
| API | http://localhost:8000 |
| Mailpit (e-mails capturés) | http://localhost:8025 |
| MySQL (depuis l'hôte) | `localhost:3307` |

Aucun e-mail ne sort réellement en développement : tout est capturé par Mailpit.

### Mettre à jour un environnement existant

Après un `git pull` qui change l'image PHP, les dépendances ou le schéma (par exemple le passage à Symfony 8.2, qui exige PHP 8.4) :

```bash
make up        # reconstruit les images (PHP 8.4) et relance les conteneurs
make install   # composer install (vendor/ partagé avec l'hôte)
make migrate   # joue les nouvelles migrations
```

Revenir sur une branche antérieure à Symfony 8.2 demande la même séquence (image PHP 8.3 et dépendances de cette branche).

### Configuration et secrets

Les fichiers `.env`, `.env.dev` et `.env.test` sont commités et ne contiennent que des **valeurs factices** (`APP_SECRET`, `JWT_PASSPHRASE` = `change_me_in_env_local`). Les vraies valeurs vont dans `cmp_records_back/.env.local`, qui est ignoré par git.

Après un changement de `JWT_PASSPHRASE`, régénère les clés. Les JWT déjà émis deviennent invalides :

```bash
docker compose exec php php bin/console lexik:jwt:generate-keypair --overwrite
```

## Commandes utiles

| Commande | Effet |
|---|---|
| `make help` | Liste toutes les commandes |
| `make start` | Première installation complète |
| `make up` / `make down` | Démarre / arrête les conteneurs (les données MySQL sont conservées) |
| `make restart` | Redémarre les conteneurs |
| `make logs` | Suit les logs des conteneurs |
| `make migrate` | Joue les migrations Doctrine |
| `make test` | Lance les tests PHPUnit (crée la base de test si besoin) |
| `make phpstan` | Analyse statique PHPStan du back (niveau 7, `src` + `tests`) |
| `make sh` | Ouvre un shell dans le conteneur PHP |
| `make lint-front` | Lint du front |
| `make typecheck-front` | Vérification des types TypeScript |
| `make e2e` / `make e2e-ui` | Tests de bout en bout Playwright (pile E2E dédiée ; `E2E_SKIP_STRIPE=1` saute le paiement) / en mode interactif |
| `make e2e-down` | Arrête la pile E2E (la pile de dev n'est pas touchée) |

Commandes Symfony et logs :

```bash
docker compose exec php php bin/console <commande>        # ex. debug:router
docker compose exec php tail -f var/log/dev.log           # logs Symfony
```

## Tests et intégration continue

### Tests du back (`make test`)

- **Unitaires** (`tests/Unit/`) : domaine et cas d'usage, sans kernel ni base. Exemples : `TimeSlot`, `Booking`, `User`, `PhoneNumber`, `CreateBookingHandler`.
- **Fonctionnels** (`tests/Functionnal/`) : appels HTTP réels sur une base de test recréée à chaque test. Ils couvrent l'authentification, les droits d'accès, les parcours Booking et User, la limitation de débit et le verrou de réservation.

### Tests de bout en bout du front (`make e2e`)

Playwright (Chromium) pilote le front dans un vrai navigateur, sur une **pile E2E dédiée** (profil Compose `e2e`) : front http://localhost:3001, back http://localhost:8001 sur sa propre base `cmp_records_e2e` (réinitialisée avant chaque suite, la base de dev n'est jamais touchée), Mailpit partagé et un second écouteur `stripe-cli` pour les webhooks. Parcours : inscription (e-mail de bienvenue lu dans Mailpit), connexion / déconnexion, mot de passe oublié, réservation sans tarif, paiement de l'acompte sur Stripe Checkout (carte de test 4242), annulation avec remboursement, accès admin refusé à un client, planning admin.

Prérequis : `make up`, Node 22 sur l'hôte, `npm install` puis `npx playwright install chromium` dans `cmp_records_front`, clé Stripe de **test** dans `cmp_records_back/.env.local` (sinon `E2E_SKIP_STRIPE=1 make e2e`). Détails : `CLAUDE.md` (section « Tests et CI ») et `cmp_records_front/CLAUDE.md`.

### CI GitHub Actions

Le workflow [`.github/workflows/ci.yml`](.github/workflows/ci.yml) tourne à chaque push et pull request sur `master` et `develop`.

| Job | Étapes |
|---|---|
| **Back** (PHP 8.4, MySQL 8) | `composer install`, génération des clés JWT, migrations, `doctrine:schema:validate`, PHPUnit, PHPStan |
| **Front** (Node 22) | `npm ci`, `npm audit` (niveau high, dépendances de production), lint (CLI ESLint), typecheck, build |
| **E2E** (après Back et Front) | Suite Playwright sans paiement Stripe (`E2E_SKIP_STRIPE=1`) : back `php -S` sur :8001, front en build de production sur :3001, MySQL et Mailpit en services ; rapport en artefact si échec |

## Sécurité

- **Authentification JWT** (Lexik), vérifiée par le firewall Symfony.
- **Contrôle d'accès** :
  - routes publiques : connexion, inscription, mot de passe oublié et réinitialisation, `GET /api/booking/services`, `GET /api/booking/slots` (créneaux pris, sans donnée client) ;
  - JWT exigé sur le reste de `/api` ;
  - `ROLE_ADMIN` exigé sur `/admin`.
- **Droits propriétaire / admin** : un utilisateur ne voit et ne modifie que son propre compte et ses propres réservations. Le client d'une réservation est toujours pris dans le JWT.
- **Limitation de débit** (réponse 429 + en-tête `Retry-After`) :

  | Action | Limites |
  |---|---|
  | Connexion | 5 échecs / 5 min par e-mail + IP, 30 / 15 min par IP |
  | Inscription | 5 / h par IP |
  | Mot de passe oublié | 5 / 15 min par IP, 3 / h par e-mail |
  | Création de réservation | 20 / h par utilisateur |

- **Mot de passe oublié** :
  - jeton aléatoire de 256 bits, dont seule l'empreinte SHA-256 est stockée ;
  - valable 1 h, à usage unique ;
  - même réponse que le compte existe ou non.
- **Validation dans le domaine** : e-mail, nom, numéro de téléphone (10 chiffres commençant par 0, formats `+33` / `0033` acceptés et normalisés), cohérence des créneaux.
- **Secrets** : aucune vraie valeur dans le dépôt ; clés JWT `config/jwt/*.pem` ignorées par git.

## Feuille de route

- [ ] Endpoint `/api/contact` (le formulaire de contact du front l'appelle déjà).
- [ ] Back des pages admin paiements, messages et graphiques. Pour l'instant : état vide pour les paiements, données simulées pour les messages et les graphiques.
- [ ] Brancher les boutons Modifier / Supprimer de la page admin utilisateurs.
- [ ] Émettre un nouveau JWT après un changement d'e-mail (le token porte l'e-mail).
- [ ] Sortir le JWT du `localStorage` côté front.
- [ ] Faire tourner les anciens secrets restés dans l'historique git.
- [ ] Mettre à jour Next.js / React et Symfony.
- [ ] Configurer `trusted_proxies` si l'API passe derrière un reverse proxy (sinon la limitation de débit par IP voit l'IP du proxy).
- [ ] Ranger les composants partagés du front (`src/app/components/*`) dans `src/components/`.
