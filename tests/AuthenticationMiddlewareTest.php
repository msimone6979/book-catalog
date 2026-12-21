<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Auth\Authenticator;
use App\Auth\SessionAuthenticator;
use App\Middleware\AuthenticationMiddleware;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class AuthenticationMiddlewareTest extends TestCase
{
    private const VALID_SESSION = ['user' => ['id' => 1, 'username' => 'msimone', 'nome' => 'Matteo']];

    public function testRequestWithoutUserIsRejected(): void
    {
        $response = $this->process('GET', '/public/volume/list', []);

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame('application/json', $response->getHeaderLine('Content-Type'));
    }

    public function testRequestWithSessionUserIsAccepted(): void
    {
        $handler = $this->handler();
        $response = $this->process('GET', '/public/volume/list', self::VALID_SESSION, $handler);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('msimone', $handler->request->getAttribute('user')['username']);
    }

    public function testWriteRequestWithoutUserIsRejected(): void
    {
        $response = $this->process('DELETE', '/public/volume/3', []);

        $this->assertSame(401, $response->getStatusCode());
    }

    public function testPublicPathIsAccessibleWithoutUser(): void
    {
        $this->assertSame(200, $this->process('GET', '/public/', [])->getStatusCode());
        $this->assertSame(200, $this->process('GET', '/public', [])->getStatusCode());
    }

    public function testPreflightRequestIsNotBlocked(): void
    {
        $this->assertSame(200, $this->process('OPTIONS', '/public/volume/list', [])->getStatusCode());
    }

    public function testInvalidSessionUserIsRejected(): void
    {
        $session = ['user' => ['id' => 'abc', 'username' => 'msimone']];

        $this->assertSame(401, $this->process('GET', '/public/volume/list', $session)->getStatusCode());
    }

    public function testNextAuthenticatorIsTriedWhenFirstFails(): void
    {
        $token = new class implements Authenticator {
            public function authenticate(ServerRequestInterface $request): ?array
            {
                return $request->getHeaderLine('Authorization') === 'Bearer valid'
                    ? ['id' => 2, 'username' => 'app']
                    : null;
            }
        };

        $middleware = new AuthenticationMiddleware(
            new ResponseFactory(),
            [new SessionAuthenticator(fn () => []), $token],
            ['/'],
            '/public'
        );
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/public/volume/list')
            ->withHeader('Authorization', 'Bearer valid');

        $this->assertSame(200, $middleware->process($request, $this->handler())->getStatusCode());
    }

    private function process(string $method, string $path, array $session, ?RequestHandlerInterface $handler = null): ResponseInterface
    {
        $middleware = new AuthenticationMiddleware(
            new ResponseFactory(),
            [new SessionAuthenticator(fn () => $session)],
            ['/'],
            '/public'
        );
        $request = (new ServerRequestFactory())->createServerRequest($method, $path);

        return $middleware->process($request, $handler ?? $this->handler());
    }

    private function handler(): RecordingRequestHandler
    {
        return new RecordingRequestHandler();
    }
}

/**
 * Answers 200 and keeps the request it received, to check what the middleware passed on.
 */
final class RecordingRequestHandler implements RequestHandlerInterface
{
    public ?ServerRequestInterface $request = null;

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $this->request = $request;
        return (new ResponseFactory())->createResponse(200);
    }
}
