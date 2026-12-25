<?php

declare(strict_types=1);

namespace Campanella\Command;

/**
 * A word of the text form: either a plain value or a name=value pair.
 */
final readonly class Token
{
    public function __construct(
        public string $value,
        public ?string $name = null,
    ) {}

    /**
     * For a word whose quotes were already removed, for example by the shell.
     */
    public static function fromWord(string $word): self
    {
        return preg_match('/^([a-z][a-z0-9-]*)=(.*)$/s', $word, $match) === 1
            ? new self($match[2], $match[1])
            : new self($word);
    }
}
