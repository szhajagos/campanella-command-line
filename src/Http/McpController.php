<?php

declare(strict_types=1);

namespace Campanella\Http;

use Campanella\Ai\Assistant;
use Campanella\Core\Version;
use Campanella\Mcp\Tools;
use Campanella\OAuth\Grants;
use Mcp\Server\Server;
use Mcp\Server\Transport\CallbackStream;
use Mcp\Server\Transport\Http\Middleware\DnsRebindingProtectionMiddleware;
use Mcp\Server\Transport\StreamableHttpTransport;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The MCP endpoint, which AI assistants connect to.
 */
final readonly class McpController implements Area
{
    public const string ADDRESS = '/mcp';

    /**
     * What an app may ask without a token. Anything else makes it start the sign-in.
     */
    private const array PUBLIC_METHODS = [
        'initialize', 'notifications/initialized', 'notifications/cancelled', 'ping', 'server/discover', 'tools/list',
    ];

    private const int MAXIMUM_BYTES = 2 * 1024 * 1024;

    /** Requests carry a token and no cookies, so these sites gain nothing from a visitor's browser. */
    private const array ORIGINS = ['https://claude.ai', 'https://claude.com'];

    public function __construct(
        private Assistant $assistant,
        private Grants $grants,
        private bool $insecureAllowed,
    ) {}

    public function owns(string $address): bool
    {
        return $address === self::ADDRESS;
    }

    public function handle(Request $request, string $address): Response
    {
        if (!$request->isSecure() && !$this->insecureAllowed) {
            return new Response('The MCP endpoint works over HTTPS only.', Response::HTTP_FORBIDDEN, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $authorization = (string) $request->headers->get('Authorization');
        $user = preg_match('/^Bearer +(\S+)$/Di', $authorization, $match) === 1 ? $this->grants->user($match[1]) : null;
        if ($user === null && $authorization !== '') {
            return $this->askForSignIn($request, 'invalid_token', 'The token is not valid any more.');
        }
        $body = $request->getContent();
        if ($user === null && self::needsUser($body)) {
            return $this->askForSignIn($request);
        }

        $builder = Server::builder()
            ->setServerInfo(Version::NAME, Version::NUMBER)
            ->setInstructions(Tools::INSTRUCTIONS);
        new Tools($this->assistant, $user, $request->getSchemeAndHttpHost() . $request->getBaseUrl() . AdminController::PROPOSALS)->register($builder);

        $factory = new Psr17Factory();
        $answer = $builder->build()->run(new StreamableHttpTransport(
            new ServerRequest($request->getMethod(), $request->getUri(), $request->headers->all(), $body),
            $factory,
            $factory,
            middleware: [new DnsRebindingProtectionMiddleware([$request->getHost()], self::ORIGINS)],
            maxBodyBytes: self::MAXIMUM_BYTES,
        ));

        $stream = $answer->getBody();
        // Only subscriptions are streams. There is nothing to subscribe to, so they end at once.
        $content = $stream instanceof CallbackStream ? implode('', iterator_to_array($stream->chunks() ?? [], false)) : (string) $stream;
        $response = new Response($content, $answer->getStatusCode(), $answer->getHeaders());
        $response->headers->set('Cache-Control', 'no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    /**
     * Messages that are not valid go on to the library, which explains what is wrong with them.
     */
    private static function needsUser(string $body): bool
    {
        $message = json_decode($body, true);
        $method = \is_array($message) ? $message['method'] ?? null : null;

        return \is_string($method) && !\in_array($method, self::PUBLIC_METHODS, true);
    }

    /**
     * Assistants show their "connect" button for this answer only, not for an error inside a successful one.
     */
    private function askForSignIn(Request $request, string $error = '', string $description = ''): Response
    {
        $challenge = \sprintf('Bearer resource_metadata="%s"', OAuthController::resourceMetadata($request));
        if ($error !== '') {
            $challenge .= \sprintf(', error="%s", error_description="%s"', $error, $description);
        }

        return new JsonResponse(
            ['error' => $error ?: 'unauthorized', 'error_description' => $description ?: 'Sign in to use this tool.'],
            Response::HTTP_UNAUTHORIZED,
            ['WWW-Authenticate' => $challenge, 'Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff'],
        );
    }
}
