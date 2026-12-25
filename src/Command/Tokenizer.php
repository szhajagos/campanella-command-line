<?php

declare(strict_types=1);

namespace Campanella\Command;

final class Tokenizer
{
    /**
     * Splits a line into words. Double quotes allow \" \\ \n and \t, single quotes
     * keep everything as it is, and # at the start of a word begins a comment.
     *
     * @return list<Token>
     */
    public static function tokenize(string $line): array
    {
        $tokens = [];
        $length = \strlen($line);
        $offset = 0;

        while (true) {
            $offset += strspn($line, " \t\r\n", $offset);
            if ($offset >= $length || $line[$offset] === '#') {
                return $tokens;
            }

            $name = null;
            if (preg_match('/\G([a-z][a-z0-9-]*)=/', $line, $match, 0, $offset) === 1) {
                $name = $match[1];
                $offset += \strlen($match[0]);
            }

            $value = '';
            while ($offset < $length && !str_contains(" \t\r\n", $line[$offset])) {
                if ($line[$offset] === '"' || $line[$offset] === "'") {
                    $value .= self::quoted($line, $offset);
                } else {
                    $plain = strcspn($line, " \t\r\n\"'", $offset);
                    $value .= substr($line, $offset, $plain);
                    $offset += $plain;
                }
            }
            $tokens[] = new Token($value, $name);
        }
    }

    private static function quoted(string $line, int &$offset): string
    {
        $pattern = $line[$offset] === '"' ? '/\G"((?:[^"\\\\]|\\\\.)*+)"/s' : "/\\G'([^']*+)'/";
        if (preg_match($pattern, $line, $match, 0, $offset) !== 1) {
            throw new CommandError(\sprintf('The quote opened at character %d is not closed.', mb_strlen(substr($line, 0, $offset)) + 1));
        }
        $isDouble = $line[$offset] === '"';
        $offset += \strlen($match[0]);

        return $isDouble
            ? (string) preg_replace_callback(
                '/\\\\(.)/s',
                static fn(array $escape): string => match ($escape[1]) {
                    'n' => "\n",
                    't' => "\t",
                    '"', '\\' => $escape[1],
                    default => $escape[0],
                },
                $match[1],
            )
            : $match[1];
    }
}
