# book-catalog

## Application for managing the information of a catalog of books

## Data model

- `Articolo` (abstract): data shared by every catalog article (title, description,
  genre, price, year, language...). Class Table Inheritance: the `articolo`
  table holds the common data, one table per type holds the specific data, and
  the `tipo` column tells the type. The title is unique per type.
- `Volume` extends `Articolo` (books). `Film` and `Album` will follow.
- `Persona`: people (authors, directors, artists...), linked to the articles
  through `ArticoloPersona` with a role (`RuoloPersona`): an article can have
  several people, each with its own role.
- `Azienda`: companies (publishers, labels, production companies).

- `Desiderio`: an article in the wish list of a user. The catalog is shared, each
  user has their own wish list. `Articolo::inCatalogo` is false while the article
  is only in the wish lists.

The API routes `/autore` and `/casa-editrice` are kept for the web pages and work
on `Persona` and `Azienda`.

## Development data

```
php bin/console migrations:migrate
php create-utente.php     # users msimone and ospite / password
php fill-database.php
```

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

## End-to-end tests

The main paths of the pages (login, articles, popups, wish list, profile) run in
a real browser with Playwright. They need `inc/inc.conf.php` and a migrated
database, and delete the data they create.

```
npm ci
npx playwright install chromium
npm run test:e2e
```

Playwright has no Chromium for macOS 12. There, skip `playwright install` and use
the Google Chrome installed on the Mac:

```
E2E_CHANNEL=chrome npm run test:e2e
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

## Templates

Pages are being moved to Twig templates (`templates/`). The shared layout is
`templates/layout/base.html.twig` (sidebar, top bar, footer, assets); a page
extends it and fills the `title` and `content` blocks. Legacy PHP pages render
a template with `App\View\ViewFactory::render()`; the same Twig instance can be
used by Slim routes through `slim/twig-view`.
