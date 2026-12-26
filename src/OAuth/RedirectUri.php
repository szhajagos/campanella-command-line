<?php

declare(strict_types=1);

namespace Campanella\OAuth;

/**
 * Where an app wants the answer of the sign-in: an HTTPS address or a program on the person's own computer.
 */
final readonly class RedirectUri
{
    private const int MAXIMUM_LENGTH = 1000;
    private const string HTTPS = '~^(https://(?:[a-z0-9-]+\.)+[a-z0-9-]+(?::\d{1,5})?)(?:[/?][!-"$-\[\]-\~]*)?$~Di';
    private const string LOOPBACK = '~^(http://(?:localhost|127\.0\.0\.1|\[::1\]))(:\d{1,5})?(/[!-"$-\[\]-\~]*)?$~D';

    public string $origin;
    public bool $isLoopback;
    /** Programs listen on whichever port is free, so the port does not count for them (RFC 8252, 7.3). */
    private string $comparable;

    /**
     * @throws OAuthError when it is of another kind
     */
    public function __construct(public string $value)
    {
        $isLoopback = preg_match(self::LOOPBACK, $value, $match) === 1;
        if (\strlen($value) > self::MAXIMUM_LENGTH || (!$isLoopback && preg_match(self::HTTPS, $value, $match) !== 1)) {
            throw new OAuthError(OAuthError::INVALID_REDIRECT_URI, 'A redirect URI is an https address, or an http address of this computer.');
        }
        $port = $isLoopback ? $match[2] ?? '' : '';
        $this->isLoopback = $isLoopback;
        $this->origin = $match[1] . $port;
        $this->comparable = $isLoopback ? $match[1] . ($match[3] ?? '') : $value;
    }

    public function matches(self $registered): bool
    {
        return $this->comparable === $registered->comparable;
    }

    public function host(): string
    {
        return (string) preg_replace('~^https?://~i', '', $this->origin);
    }

    /**
     * @param array<string, string> $parameters
     */
    public function with(array $parameters): string
    {
        return $this->value . (str_contains($this->value, '?') ? '&' : '?') . http_build_query($parameters, encoding_type: \PHP_QUERY_RFC3986);
    }
}
