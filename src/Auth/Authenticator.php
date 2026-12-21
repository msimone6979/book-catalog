<?php

namespace App\Auth;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Resolves the authenticated user of an API request.
 *
 * Implementations: SessionAuthenticator (web pages). A token based
 * authenticator can be added later for the mobile app.
 */
interface Authenticator
{
    /**
     * @return array|null user data (at least "id" and "username"), null if not authenticated
     */
    public function authenticate(ServerRequestInterface $request): ?array;
}
