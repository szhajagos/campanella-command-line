<?php

declare(strict_types=1);

namespace Campanella\News;

use Doctrine\DBAL\Connection;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Visits the feeds and APIs whose time has come. Started by a scheduled task, never by a visitor.
 */
final readonly class Fetcher
{
    private const int MAXIMUM_BYTES = 5 * 1024 * 1024;
    private const string USER_AGENT = 'Campanella news reader (+https://github.com/szhajagos/campanella-command-line)';

    /**
     * @param HttpClientInterface $http must refuse addresses of the internal network
     */
    public function __construct(
        private Connection $connection,
        private Sources $sources,
        private Inbox $inbox,
        private Keys $keys,
        private HttpClientInterface $http,
    ) {}

    /**
     * @return array<string, string>|null what happened, by source; null if another run is still busy
     */
    public function fetchDue(): ?array
    {
        return $this->alone(function (): array {
            $results = [];
            foreach ($this->sources->all() as $source) {
                if ($source->isDue(new \DateTimeImmutable())) {
                    $results[$source->name] = $this->fetch($source);
                }
            }
            $this->inbox->clean();

            return $results;
        });
    }

    /**
     * @return array<string, string>|null like fetchDue()
     */
    public function fetchNow(Source $source): ?array
    {
        return $this->alone(fn(): array => [$source->name => $this->fetch($source)]);
    }

    /**
     * @template T
     *
     * @param \Closure(): T $work
     *
     * @return T|null null if another run is busy
     */
    private function alone(\Closure $work): mixed
    {
        // The names of locks are common to the whole server.
        $lock = "CONCAT('news ', MD5(DATABASE()))";
        if ($this->connection->fetchOne("SELECT GET_LOCK($lock, 0)") !== 1) {
            return null;
        }
        try {
            return $work();
        } finally {
            $this->connection->fetchOne("SELECT RELEASE_LOCK($lock)");
        }
    }

    private function fetch(Source $source): string
    {
        $key = '';
        try {
            $needsKey = str_contains($source->address . $source->header, '{key}');
            $key = $needsKey ? $this->keys->get($source) : '';

            return $this->visit($source, $key);
        } catch (UnreadableNews $problem) {
            $error = $problem->getMessage();
        } catch (ExceptionInterface $exception) {
            // Such messages contain the address, and the address may contain the key.
            $error = 'The server cannot be reached: ' . ($key === '' ? $exception->getMessage() : str_replace([$key, rawurlencode($key)], '***', $exception->getMessage()));
        }
        $this->sources->failed($source, $error);

        return 'FAILED: ' . $error;
    }

    /**
     * @throws ExceptionInterface
     * @throws UnreadableNews
     */
    private function visit(Source $source, #[\SensitiveParameter] string $key): string
    {
        $headers = [
            'User-Agent' => self::USER_AGENT,
            'Accept' => $source->type === SourceType::Json
                ? 'application/feed+json, application/json, */*;q=0.1'
                : 'application/rss+xml, application/atom+xml, application/xml;q=0.9, text/xml;q=0.9, */*;q=0.1',
        ];
        if ($source->header !== '') {
            [$name, $value] = explode(':', $source->header, 2);
            $headers[$name] = trim(str_replace('{key}', $key, $value));
        }
        // Without a change the server answers with a few bytes only.
        if ($source->visited === $source->identity()) {
            $headers += array_filter(['If-None-Match' => $source->etag, 'If-Modified-Since' => $source->modified]);
        }

        $response = $this->http->request('GET', str_replace('{key}', rawurlencode($key), $source->address), [
            'headers' => $headers,
            // A redirect must not carry the key to somebody else.
            'max_redirects' => $key === '' ? 5 : 0,
            'timeout' => 10,
            'max_duration' => 30,
            'on_progress' => static function (int $received): void {
                if ($received > self::MAXIMUM_BYTES) {
                    throw new \RuntimeException('The answer is too long.');
                }
            },
        ]);
        $status = $response->getStatusCode();
        if ($status === 304) {
            $this->sources->succeeded($source, $source->etag, $source->modified);

            return 'nothing has changed';
        }
        if ($status !== 200) {
            throw new UnreadableNews(\sprintf('The server answered with the status %d.', $status));
        }

        $content = $response->getContent();
        $answer = $response->getHeaders();
        if ($source->type === SourceType::Json) {
            $items = JsonReader::read($content, $source->fields, $source->address);
        } else {
            preg_match('/;\s*charset="?([\w-]+)/i', $answer['content-type'][0] ?? '', $charset);
            $items = FeedReader::read($content, $source->address, $charset[1] ?? '');
        }
        $new = $this->inbox->take($source, $items);
        $this->sources->succeeded($source, self::remembered($answer['etag'][0] ?? ''), self::remembered($answer['last-modified'][0] ?? ''));

        return \sprintf('%d items, %d of them new', \count($items), $new);
    }

    private static function remembered(string $header): string
    {
        return \strlen($header) <= 255 ? mb_scrub($header) : '';
    }
}
