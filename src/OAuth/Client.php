<?php

declare(strict_types=1);

namespace Campanella\OAuth;

/**
 * An app that would like to act as an AI user.
 */
final readonly class Client
{
    /**
     * @param string             $name         what the app calls itself; nobody has checked it
     * @param string|null        $host         the site that vouches for the app, or null if it registered itself
     * @param list<RedirectUri>  $redirectUris
     */
    public function __construct(
        public string $id,
        public string $name,
        public ?string $host,
        private array $redirectUris,
    ) {}

    public function allows(RedirectUri $uri): bool
    {
        return array_any($this->redirectUris, static fn(RedirectUri $registered): bool => $uri->matches($registered));
    }

    public function label(): string
    {
        return $this->host ?? \sprintf('%s (unverified)', $this->name);
    }
}
