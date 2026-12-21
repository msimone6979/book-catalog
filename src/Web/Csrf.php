<?php

namespace App\Web;

/**
 * CSRF token for the forms of the web pages, kept in the session.
 */
final class Csrf
{
    private const KEY = 'csrf_token';

    public static function token(): string
    {
        if (empty($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::KEY];
    }

    public static function isValid(?string $token): bool
    {
        return !empty($_SESSION[self::KEY]) && is_string($token) && hash_equals($_SESSION[self::KEY], $token);
    }
}
