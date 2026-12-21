# book-catalog

## Application for managing the information of a catalog of books

Doctrine command line:

## Update schema

```
php vendor/bin/doctrine orm:schema-tool:update --force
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
