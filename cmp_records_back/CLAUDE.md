# cmp_records_back — API Symfony

## Commandes

```bash
composer install
php bin/console lexik:jwt:generate-keypair          # clés dans config/jwt/ (gitignorées)
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n
symfony serve                                       # https://localhost:8000 (URL attendue par le front)
php bin/phpunit                                     # tests
vendor/bin/phpstan analyse src                      # analyse statique (pas de phpstan.neon : niveau par défaut, sans l'extension Symfony)
php bin/console debug:router                        # routes
```

Config locale dans `.env.local` (jamais commité) : `DATABASE_URL`, `APP_SECRET`, `JWT_PASSPHRASE`, `MAILER_DSN`, `APP_FRONTEND_URL` et `APP_EMAIL_FROM` (valeurs de dev dans `.env`).

## Architecture actuelle : deux mondes cohabitent

### Legacy MVC (en production, à migrer)

- `src/Entity/` : `User` (table `users`), `Booking` — ids `int` auto-incrémentés, attributs `#[ApiResource]` directement sur les entités.
- `src/Controller/` : `AuthController` (`/api/login`, `/api/registration`, `/forgot/password`, `/reset/password`, `/verify/{token}`), `BookingController` (sous `/api` : `POST /bookings`, `GET /bookings/user/{userId}`, `GET /booking/services`, `GET /booking/slots`), `AdminController` (`/admin/bookings`, `/admin/users`), `UserController` (`PATCH /api/user/{id}`).
- `src/Service/` : `BookingService`, `AuthManager`, `UserManager`, `EmailNotificationManager`, `ServiceCatalog`.
- `src/Dto/CreateBookingDto.php`, `src/Repository/`.

Défauts connus : `BookingService` renvoie des `JsonResponse` (rôle du contrôleur) ; `Booking::setTotalTime()` ignore son argument. `BookingService::create` duplique `isPast`/`isSlotTaken` du domaine (TODO à retirer au branchement du handler).

### Cible Hexagonal / DDD (commencée)

```
src/<Context>/
├── Domain/          # PHP pur : Entity, ValueObject, Enum, Exception, Repository (interfaces)
├── Application/     # Command/ + Query/ : un dossier par cas d'usage (XxxCommand + XxxHandler)
└── Infrastructure/  # Doctrine (repository + mapping XML), Controller/ApiPlatform, Mailer…
```

Existant dans `src/Booking/` :
- `Domain/Entity/Booking` — agrégat, id `Uuid` v4, constructeur privé, factory `Booking::create()` qui refuse un créneau passé.
- `Domain/ValueObject/TimeSlot` — fin > début, `isPast()`, `totalTime()`.
- `Domain/Enum/ServiceType`, `Domain/Exception/{InvalidBookingException, SlotAlreadyTakenException}`.
- `Domain/Repository/BookingRepositoryInterface` — `save`, `findById`, `delete`, `findByUser`, `isSlotTaken`.
- `Application/Command/CreateBooking/{CreateBookingCommand, CreateBookingHandler}`.

**Manque** : `Booking/Infrastructure` (repository Doctrine, mapping), le branchement du handler (appel direct, ou bus Messenger dédié à créer : seul `messenger.bus.default` existe), le contexte `User`, les Queries.

## Règles DDD du projet

- `Domain/` ne dépend d'aucun framework, sauf `Symfony\Component\Uid\Uuid` (déjà utilisé). Pas d'attributs Doctrine ni API Platform dans le domaine.
- Mapping Doctrine du domaine en **XML** dans `src/<Context>/Infrastructure/Persistence/Doctrine/Mapping/`, à déclarer dans `config/packages/doctrine.yaml` (aujourd'hui seul `src/Entity` est mappé, en attributs).
- Invariants dans le domaine (factories nommées, value objects immuables), pas de setters publics.
- Exceptions métier qui étendent `\DomainException`, traduites en HTTP (400/409/404) dans l'Infrastructure.
- Un cas d'usage = une Command (ou Query) + un Handler `final` avec `__invoke`.
- Identifiants : `Uuid` v4. La migration des ids `int` du legacy doit passer par une migration Doctrine explicite, à valider avec Hassan avant de l'écrire.
- Pendant la migration, garder les routes existantes compatibles pour ne pas casser le front.
- Toujours générer une migration (`make:migration` ou `doctrine:migrations:diff`) pour tout changement de schéma, et la relire.

## Tests

- `tests/Functionnal/` (orthographe existante, garder), namespace `App\Tests\Functionnal` : `ApiTestCase` (schéma recréé à chaque test, helpers `createUser`, `createAdmin`, `createBooking`, `api()` avec ou sans JWT), `AuthTest`, `AccessControlTest`, `BookingApiTest`. Prérequis : `doctrine:database:create --env=test` et clés JWT générées.
- Nouveaux tests unitaires du domaine dans `tests/Unit/<Context>/…` — sans kernel, sans base.
- CI : `cmp_records_back/.github/workflows/ci.yml` (PHP 8.2, MySQL 8, `php bin/phpunit`). Attention : GitHub ne lit que `.github/workflows/` **à la racine du dépôt**, et le workflow vise la branche `main` alors que la branche par défaut est `master` → en l'état, la CI ne tourne jamais.
