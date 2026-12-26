<?php

declare(strict_types=1);

namespace Campanella\News;

use Campanella\Site\Setting;
use Campanella\Site\Settings;
use Doctrine\DBAL\Connection;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Visits the feeds, APIs and web pages whose time has come. Started by a scheduled task, never by a visitor.
 */
final readonly class Fetcher
{
    private const int MAXIMUM_BYTES = 5 * 1024 * 1024;
    /** Seconds between two pages of the same site. */
    private const int PAUSE = 1;
    private const string USER_AGENT = Robots::NAME . ' news reader (+https://github.com/szhajagos/campanella-command-line)';

    private const string FORBIDDEN = 'The site does not allow programs to read this page (robots.txt).';

    /**
     * @param HttpClientInterface $http must refuse addresses of the internal network
     */
    public function __construct(
        private Connection $connection,
        private Sources $sources,
        private Inbox $inbox,
        private Keys $keys,
        private HttpClientInterface $http,
        private Settings $settings,
    ) {}

    /**
     * @return array<string, string>|null what happened, by source; null if another run is still busy
     */
    public function fetchDue(): ?array
    {
        return $this->alone(function (): array {
            $results = $visited = [];
            $robots = new Robots($this->http, self::USER_AGENT);
            foreach ($this->sources->all() as $source) {
                if ($source->isDue(new \DateTimeImmutable())) {
                    if ($source->type === SourceType::Page) {
                        $host = Link::host($source->address);
                        if (isset($visited[$host])) {
                            sleep(self::PAUSE);
                        }
                        $visited[$host] = true;
                    }
                    $results[$source->name] = $this->fetch($source, $robots);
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
        return $this->alone(fn(): array => [$source->name => $this->fetch($source, new Robots($this->http, self::USER_AGENT))]);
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

    private function fetch(Source $source, Robots $robots): string
    {
        $key = '';
        try {
            $needsKey = str_contains($source->address . $source->header, '{key}');
            $key = $needsKey ? $this->keys->get($source) : '';

            return $this->visit($source, $key, $robots);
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
    private function visit(Source $source, #[\SensitiveParameter] string $key, Robots $robots): string
    {
        $address = str_replace('{key}', rawurlencode($key), $source->address);
        if ($source->type === SourceType::Page && !$robots->allows($address)) {
            throw new UnreadableNews(self::FORBIDDEN);
        }

        $headers = [
            'User-Agent' => self::USER_AGENT,
            'Accept' => match ($source->type) {
                SourceType::Json => 'application/feed+json, application/json, */*;q=0.1',
                SourceType::Page => 'text/html, application/xhtml+xml;q=0.9, */*;q=0.1',
                default => 'application/rss+xml, application/atom+xml, application/xml;q=0.9, text/xml;q=0.9, */*;q=0.1',
            },
        ];
        if ($source->header !== '') {
            [$name, $value] = explode(':', $source->header, 2);
            $headers[$name] = trim(str_replace('{key}', $key, $value));
        }
        // Without a change the server answers with a few bytes only.
        if ($source->visited === $source->identity()) {
            $headers += array_filter(['If-None-Match' => $source->etag, 'If-Modified-Since' => $source->modified]);
        }

        $response = $this->http->request('GET', $address, [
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

        // A redirect may lead to a page that robots shall not read.
        $final = $response->getInfo('url');
        $final = \is_string($final) ? $final : $address;
        if ($source->type === SourceType::Page && $final !== $address && !$robots->allows($final)) {
            throw new UnreadableNews(self::FORBIDDEN);
        }
        $content = $response->getContent();
        $answer = $response->getHeaders();
        preg_match('/;\s*charset="?([\w-]+)/i', $answer['content-type'][0] ?? '', $charset);
        $items = match ($source->type) {
            SourceType::Json => JsonReader::read($content, $source->fields, $source->address),
            SourceType::Page => PageReader::read($content, $source->fields, $final, $charset[1] ?? '', $this->timezone()),
            default => FeedReader::read($content, $source->address, $charset[1] ?? ''),
        };
        $new = $this->inbox->take($source, $items);
        $this->sources->succeeded($source, self::remembered($answer['etag'][0] ?? ''), self::remembered($answer['last-modified'][0] ?? ''));

        return \sprintf('%d items, %d of them new', \count($items), $new);
    }

    private function timezone(): \DateTimeZone
    {
        return new \DateTimeZone((string) $this->settings->all()[Setting::SiteTimezone->value] ?: 'UTC');
    }

    private static function remembered(string $header): string
    {
        return \strlen($header) <= 255 ? mb_scrub($header) : '';
    }
}
