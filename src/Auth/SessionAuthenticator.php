<?php

namespace App\Auth;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Authenticates API requests made by the web pages, using the PHP session
 * created by authenticate.php.
 */
class SessionAuthenticator implements Authenticator
{
    /** @var callable(): array */
    private $sessionReader;

    /**
     * @param callable|null $sessionReader returns the session data; defaults to the PHP session
     */
    public function __construct(?callable $sessionReader = null)
    {
        $this->sessionReader = $sessionReader ?? [self::class, 'readPhpSession'];
    }

    public function authenticate(ServerRequestInterface $request): ?array
    {
        $session = ($this->sessionReader)();
        $user = $session['user'] ?? null;

        if (!is_array($user) || empty($user['username']) || !isset($user['id'])
            || !preg_match('/^[0-9]{1,11}$/', (string) $user['id'])) {
            return null;
        }

        return $user;
    }

    /**
     * Read the PHP session without keeping it locked for the whole request.
     */
    public static function readPhpSession(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            if (headers_sent()) {
                return [];
            }
            session_start(['read_and_close' => true]);
        }

        return $_SESSION ?? [];
    }
}
