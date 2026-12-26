<?php

declare(strict_types=1);

namespace Campanella\Routing;

use Campanella\Command\CommandError;

/**
 * The address of a route. Whole segments can be variable: /news/{slug}
 */
final readonly class PathPattern
{
    /**
     * First segments that belong to the system or that .htaccess does not let through.
     */
    private const array RESERVED = [
        'admin', 'bin', 'config', 'css', 'database', 'docker', 'docs', 'hooks', 'js', 'lib', 'mcp', 'oauth',
        'public', 'src', 'templates', 'tests', 'var', 'vendor',
    ];

    private const int MAXIMUM_LENGTH = 255;

    /** The pattern without the names of its variables; two routes with the same shape would collide. */
    public string $shape;

    /** @var list<string> */
    public array $variables;

    public function __construct(public string $path)
    {
        $segment = '(?:[a-z0-9][a-z0-9_-]*|\{[a-z][a-z0-9_]*\})';
        if ($path !== '/' && preg_match("~^(?:/$segment)+\$~D", $path) !== 1) {
            throw new CommandError(
                'An address starts with / and its segments contain lowercase letters, digits, - and _, or a variable, such as /news/{slug}.',
            );
        }
        if (\strlen($path) > self::MAXIMUM_LENGTH) {
            throw new CommandError(\sprintf('An address can be at most %d characters long.', self::MAXIMUM_LENGTH));
        }
        $first = explode('/', $path)[1];
        if (\in_array($first, self::RESERVED, true)) {
            throw new CommandError(\sprintf('Addresses starting with /%s are reserved for the system.', $first));
        }

        preg_match_all('~\{([^}]+)\}~', $path, $variables);
        if (\count($variables[1]) !== \count(array_unique($variables[1]))) {
            throw new CommandError('A variable can appear only once in an address.');
        }

        $this->variables = $variables[1];
        $this->shape = (string) preg_replace('~\{[^}]+\}~', '{}', $path);
    }

    /**
     * @return array<string, string>|null the values of the variables, or null if the address does not fit
     */
    public function match(string $address): ?array
    {
        $expected = explode('/', $this->path);
        $given = explode('/', $address);
        if (\count($expected) !== \count($given)) {
            return null;
        }

        $variables = [];
        foreach ($expected as $index => $segment) {
            if (str_starts_with($segment, '{') && $given[$index] !== '') {
                $variables[trim($segment, '{}')] = $given[$index];
            } elseif ($segment !== $given[$index]) {
                return null;
            }
        }

        return $variables;
    }

    /**
     * The address with these values in the place of the variables.
     *
     * @param array<string, string> $values
     */
    public function fill(array $values): string
    {
        return (string) preg_replace_callback(
            '~\{([^}]+)\}~',
            static fn(array $match): string => rawurlencode($values[$match[1]] ?? throw new \LogicException(\sprintf('The variable "%s" has no value.', $match[1]))),
            $this->path,
        );
    }

    /**
     * Sorts fixed segments before variables, so /news/today wins over /news/{slug}.
     */
    public static function compare(self $a, self $b): int
    {
        // "~" comes after every character that a fixed segment can contain.
        return strcmp(str_replace('{}', '~', $a->shape), str_replace('{}', '~', $b->shape));
    }
}
