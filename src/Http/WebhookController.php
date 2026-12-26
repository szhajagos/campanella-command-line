<?php

declare(strict_types=1);

namespace Campanella\Http;

use Campanella\Command\CommandError;
use Campanella\News\Inbox;
use Campanella\News\JsonReader;
use Campanella\News\Keys;
use Campanella\News\SourceOptions;
use Campanella\News\Sources;
use Campanella\News\SourceType;
use Campanella\News\UnreadableNews;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Where other systems send their news. What arrives waits for the editors like any other news.
 */
final readonly class WebhookController implements Area
{
    private const int MAXIMUM_BYTES = 1024 * 1024;

    public function __construct(
        private Sources $sources,
        private Keys $keys,
        private Inbox $inbox,
        private bool $insecureAllowed,
    ) {}

    public function owns(string $address): bool
    {
        return str_starts_with($address, SourceOptions::WEBHOOKS);
    }

    public function handle(Request $request, string $address): Response
    {
        if (!$request->isSecure() && !$this->insecureAllowed) {
            return self::answer('This address works over HTTPS only.', Response::HTTP_FORBIDDEN);
        }
        if (!$request->isMethod('POST')) {
            return self::answer('Send the news with POST.', Response::HTTP_METHOD_NOT_ALLOWED, ['Allow' => 'POST']);
        }
        $name = substr($address, \strlen(SourceOptions::WEBHOOKS));
        $hasKey = preg_match('/^Bearer +(\S+)$/Di', (string) $request->headers->get('Authorization'), $match) === 1;
        // The same answer whether the source or the key is wrong.
        if (!$hasKey || preg_match('/^[a-z0-9-]+$/D', $name) !== 1 || !$this->keys->fits($name, $match[1])) {
            return self::answer('The key is missing or wrong.', Response::HTTP_UNAUTHORIZED, ['WWW-Authenticate' => 'Bearer']);
        }

        try {
            $source = $this->sources->get($name);
        } catch (CommandError) {
            return self::answer('The key is missing or wrong.', Response::HTTP_UNAUTHORIZED, ['WWW-Authenticate' => 'Bearer']);
        }
        if ($source->type !== SourceType::Webhook || $source->paused) {
            return self::answer('This source takes no news at the moment.', Response::HTTP_CONFLICT);
        }
        $body = $request->getContent();
        if (\strlen($body) > self::MAXIMUM_BYTES) {
            return self::answer('This is too long.', Response::HTTP_REQUEST_ENTITY_TOO_LARGE);
        }
        try {
            $items = JsonReader::read($body, $source->fields);
        } catch (UnreadableNews $problem) {
            $this->sources->failed($source, $problem->getMessage());

            return self::answer($problem->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $new = $this->inbox->take($source, $items);
        $this->sources->succeeded($source);

        return self::protect(new JsonResponse(['received' => \count($items), 'new' => $new], Response::HTTP_ACCEPTED));
    }

    /**
     * @param array<string, string> $headers
     */
    private static function answer(string $error, int $code, array $headers = []): Response
    {
        return self::protect(new JsonResponse(['error' => $error], $code, $headers));
    }

    private static function protect(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
