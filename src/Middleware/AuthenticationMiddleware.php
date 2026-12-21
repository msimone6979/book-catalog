<?php

namespace App\Middleware;

use App\Auth\Authenticator;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Rejects API requests without an authenticated user (HTTP 401).
 *
 * Authenticators are tried in order; the first one that recognises the user
 * wins and the user data is stored in the "user" request attribute.
 */
class AuthenticationMiddleware implements MiddlewareInterface
{
    /** @var Authenticator[] */
    private array $authenticators;

    /**
     * @param Authenticator[] $authenticators
     * @param string[] $publicPaths paths (relative to the base path) reachable without authentication
     */
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        array $authenticators,
        private array $publicPaths = [],
        private string $basePath = ''
    ) {
        $this->authenticators = $authenticators;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($request->getMethod() === 'OPTIONS' || $this->isPublic($request)) {
            return $handler->handle($request);
        }

        foreach ($this->authenticators as $authenticator) {
            $user = $authenticator->authenticate($request);
            if ($user !== null) {
                return $handler->handle($request->withAttribute('user', $user));
            }
        }

        $response = $this->responseFactory->createResponse(401);
        $response->getBody()->write('{"error":"Autenticazione richiesta"}');

        return $response->withHeader('Content-Type', 'application/json');
    }

    private function isPublic(ServerRequestInterface $request): bool
    {
        $path = $request->getUri()->getPath();
        if ($this->basePath !== '' && str_starts_with($path, $this->basePath)) {
            $path = substr($path, strlen($this->basePath));
        }
        $path = '/' . trim($path, '/');

        return in_array($path, $this->publicPaths, true);
    }
}
