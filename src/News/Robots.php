<?php

declare(strict_types=1);

namespace Campanella\News;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * What the robots.txt of a site allows (RFC 9309). Every site is asked once per run.
 */
final class Robots
{
    /** The name under which a site can address this program. */
    public const string NAME = 'Campanella';

    private const int MAXIMUM_BYTES = 512 * 1024;

    /** @var array<string, list<array{bool, string}>> by site */
    private array $rules = [];

    public function __construct(private readonly HttpClientInterface $http, private readonly string $userAgent) {}

    /**
     * @throws ExceptionInterface
     * @throws UnreadableNews
     */
    public function allows(string $address): bool
    {
        if (preg_match('~^(https?://[^/?#]+)([^#]*)~i', $address, $parts) !== 1) {
            return false;
        }
        $path = str_starts_with($parts[2], '/') ? $parts[2] : '/' . $parts[2];

        return self::permits($this->rules[strtolower($parts[1])] ??= $this->fetch($parts[1]), $path);
    }

    /**
     * @param list<array{bool, string}> $rules
     */
    public static function permits(array $rules, string $path): bool
    {
        $isAllowed = true;
        $longest = 0;
        $path = self::encode($path);
        foreach ($rules as [$allows, $pattern]) {
            $length = \strlen($pattern);
            // The most specific rule counts; between equal ones the friendlier.
            if (($length > $longest || $length === $longest && $allows) && self::fits($path, $pattern)) {
                $isAllowed = $allows;
                $longest = $length;
            }
        }

        return $isAllowed;
    }

    /**
     * @return list<array{bool, string}> whether a rule allows, and the beginning of the addresses it is about
     */
    public static function parse(string $text): array
    {
        $rules = [];
        $names = [];
        $isInRules = false;
        foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $line) {
            if (preg_match('/^\s*(user-agent|allow|disallow)\s*:\s*([^\s#]*)/i', $line, $match) !== 1) {
                continue;
            }
            $key = strtolower($match[1]);
            if ($key === 'user-agent') {
                $names = $isInRules ? [] : $names;
                $isInRules = false;
                $name = $match[2] === '*' ? '*' : strtolower((string) preg_replace('/[^a-z_-].*$/i', '', $match[2]));
                $names[] = $name;
                $rules[$name] ??= [];
                continue;
            }
            $isInRules = true;
            foreach ($match[2] === '' ? [] : array_unique($names) as $name) {
                $rules[$name][] = [$key === 'allow', self::encode($match[2])];
            }
        }

        return $rules[strtolower(self::NAME)] ?? $rules['*'] ?? [];
    }

    /**
     * @return list<array{bool, string}>
     */
    private function fetch(string $site): array
    {
        $response = $this->http->request('GET', $site . '/robots.txt', [
            'headers' => ['User-Agent' => $this->userAgent, 'Accept' => 'text/plain, */*;q=0.1'],
            'max_redirects' => 5,
            'timeout' => 10,
            'max_duration' => 30,
            'on_progress' => static function (int $received): void {
                if ($received > self::MAXIMUM_BYTES) {
                    throw new \RuntimeException('The robots.txt is too long.');
                }
            },
        ]);
        $status = $response->getStatusCode();
        if ($status >= 400 && $status < 500) {
            return [];
        }
        if ($status !== 200) {
            throw new UnreadableNews(\sprintf('The robots.txt of the site cannot be read (status %d), so its pages are left alone for now.', $status));
        }

        return self::parse($response->getContent());
    }

    private static function fits(string $path, string $pattern): bool
    {
        $isWhole = str_ends_with($pattern, '$');
        $parts = explode('*', $isWhole ? substr($pattern, 0, -1) : $pattern);
        $last = \count($parts) - 1;
        if (!str_starts_with($path, $parts[0])) {
            return false;
        }
        $position = \strlen($parts[0]);
        if ($last === 0) {
            return !$isWhole || $position === \strlen($path);
        }
        for ($index = 1; $index <= $last; ++$index) {
            if ($isWhole && $index === $last) {
                return \strlen($path) - \strlen($parts[$index]) >= $position && str_ends_with($path, $parts[$index]);
            }
            $found = $parts[$index] === '' ? $position : strpos($path, $parts[$index], $position);
            if ($found === false) {
                return false;
            }
            $position = $found + \strlen($parts[$index]);
        }

        return true;
    }

    /**
     * The same address can be written with or without encoding.
     */
    private static function encode(string $path): string
    {
        $path = (string) preg_replace_callback('/%[0-9a-f]{2}/i', static function (array $match): string {
            $character = rawurldecode($match[0]);

            return preg_match('/[A-Za-z0-9._~-]/', $character) === 1 ? $character : strtoupper($match[0]);
        }, $path);

        return (string) preg_replace_callback('/[^\x21-\x7E]/', static fn(array $match): string => rawurlencode($match[0]), $path);
    }
}
