# book-catalog

## Application for managing the information of a catalog of books

## Console

Doctrine ORM and Doctrine Migrations commands are available from a single console:

```
php bin/console list
```

## Database schema

The schema is managed with Doctrine Migrations (`migrations/`).

Create or update the database:

```
php bin/console migrations:migrate
```

After changing the entities, generate a new migration and review it before committing:

```
php bin/console migrations:diff
```

## Unit Tests:

```
./vendor/bin/phpunit --colors tests
```

## Test coverage

```
./vendor/bin/phpunit --coverage-text tests
```

## Password migration

User passwords are hashed with `password_hash()`. Passwords saved in clear text
by older versions are rehashed automatically at the next login; to hash all of
them at once run:

```
php bin/hash-passwords.php
```

## API authentication

All routes under `/public/` (except `/public/`) require an authenticated user;
unauthenticated requests get `401 {"error":"Autenticazione richiesta"}`.

Authentication is handled by `App\Middleware\AuthenticationMiddleware`, which
tries a list of `App\Auth\Authenticator` implementations in order. The web pages
use `SessionAuthenticator` (PHP session created at login); a token based
authenticator can be added for the mobile app.
