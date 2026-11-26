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

## Architecture : hexagonale / DDD par contexte

Plus de code MVC : `src/Entity`, `src/Controller`, `src/Service`, `src/Repository` et `src/Dto` ont été supprimés.

```
src/
├── Shared/
│   ├── Domain/ValueObject/UserId            # id (INT) d'un utilisateur, partagé entre contextes
│   └── Infrastructure/Persistence/Doctrine/Type/UserIdType   # type DBAL "user_id"
├── Booking/
│   ├── Domain/          # Entity/Booking, ValueObject/TimeSlot, Enum/ServiceType, Exception/*, Repository/BookingRepositoryInterface
│   ├── Application/     # Command/{CreateBooking, DeleteBooking}, Query/{GetBooking, ListUserBookings, ListAllBookings, ListBusySlots},
│   │                    # ReadModel/ (BookingView + BookingReadModelInterface), Port/BookingNotifierInterface
│   └── Infrastructure/  # Persistence/Doctrine (repository, read model DBAL, mapping XML, BookingSchemaListener),
│                        # Http (BookingController, AdminBookingController, ServiceCatalog, BookingExceptionSubscriber),
│                        # ApiPlatform (BookingResource + provider/processor), Notification/MailerBookingNotifier
└── User/
    ├── Domain/          # Entity/User, ValueObject/{Email, PhoneNumber, PersonName}, Exception/*, Repository/UserRepositoryInterface
    ├── Application/     # Command/{RegisterUser, UpdateProfile, RequestPasswordReset, ResetPassword, DeleteUser},
    │                    # Query/{Authenticate, CheckResetToken, GetUser, ListUsers}, ReadModel/UserView, Port/{PasswordHasher, UserNotifier}
    └── Infrastructure/  # Persistence/Doctrine (repository, mapping XML), Security (SecurityUser, SecurityUserProvider, SymfonyPasswordHasher),
                         # Http (AuthController, UserController, AdminUserController, UserExceptionSubscriber),
                         # ApiPlatform (UserResource + provider/processor), Notification/MailerUserNotifier
```

- Les handlers sont appelés directement par les contrôleurs / State Providers (pas de bus Messenger).
- Persistance Booking : l'agrégat est mappé sur la table `booking` existante. `booking.id` (INT) reste la clé primaire : c'est le **numéro de réservation** (`Booking::getNumber()`), exposé sous la clé `"id"` par l'API ; `booking.uuid` (ajoutée par `Version20261126120000`) porte l'identité du domaine (`Booking::getId()`, UUID v4). La FK `booking.user_id -> users.id` est déclarée par `BookingSchemaListener` (pas d'association Doctrine dans le domaine).
- Persistance User : agrégat mappé sur `users`, id INT inchangé (pas encore d'UUID).
- Sécurité : le firewall charge un `SecurityUser` (adaptateur) via `SecurityUserProvider` ; dans un contrôleur, `$this->getUser()` renvoie un `SecurityUser` (`getId(): int`).
- Les exceptions du domaine sont traduites en HTTP par `BookingExceptionSubscriber` et `UserExceptionSubscriber` (mêmes codes et payloads que l'ancienne API).
- Les ressources API Platform sont des DTO (`*Resource`) déclarés dans `config/packages/api_platform.yaml` (`mapping.paths`).

## Règles DDD du projet

- `Domain/` ne dépend d'aucun framework, sauf `Symfony\Component\Uid\Uuid` (déjà utilisé). Pas d'attributs Doctrine ni API Platform dans le domaine.
- Mapping Doctrine du domaine en **XML** dans `src/<Context>/Infrastructure/Persistence/Doctrine/Mapping/`, à déclarer dans `config/packages/doctrine.yaml` (préfixe `App\<Context>\Domain`, fichiers `Entity.Xxx.orm.xml` / `ValueObject.Xxx.orm.xml`). Les entités mappées ne sont pas `final` (proxies Doctrine sous PHP < 8.4).
- Invariants dans le domaine (factories nommées, value objects immuables), pas de setters publics.
- Exceptions métier qui étendent `\DomainException`, traduites en HTTP (400/409/404) dans l'Infrastructure.
- Un cas d'usage = une Command (ou Query) + un Handler `final` avec `__invoke`.
- Identifiants : `Uuid` v4. La migration des ids `int` du legacy doit passer par une migration Doctrine explicite, à valider avec Hassan avant de l'écrire.
- Pendant la migration, garder les routes existantes compatibles pour ne pas casser le front.
- Toujours générer une migration (`make:migration` ou `doctrine:migrations:diff`) pour tout changement de schéma, et la relire.

## Tests

- `tests/Functionnal/` (orthographe existante, garder), namespace `App\Tests\Functionnal` : `ApiTestCase` (schéma recréé à chaque test, helpers `createUser`/`createAdmin` (renvoient un `App\User\Domain\Entity\User`), `createBooking` (renvoie l'agrégat Booking : utiliser `getNumber()` dans les URL), `api()` avec ou sans JWT), `AuthTest`, `AccessControlTest`, `BookingApiTest`, `UserApiTest`. Prérequis : `doctrine:database:create --env=test` et clés JWT générées.
- Tests unitaires du domaine dans `tests/Unit/<Context>/…` — sans kernel, sans base (`Booking/Domain`, `User/Domain`).
- CI : `cmp_records_back/.github/workflows/ci.yml` (PHP 8.2, MySQL 8, `php bin/phpunit`). Attention : GitHub ne lit que `.github/workflows/` **à la racine du dépôt**, et le workflow vise la branche `main` alors que la branche par défaut est `master` → en l'état, la CI ne tourne jamais.
