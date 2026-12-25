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
        $offset = 0;

        return self::read($line, $offset, null);
    }

    /**
     * Reads one command of a script and moves the offset behind it. A line break ends
     * the command, except in quotes. $name stands for the value of a variable, except
     * in single quotes; \$ is a plain dollar sign.
     *
     * @param array<string, string> $variables
     *
     * @return list<Token>
     */
    public static function tokenizeCommand(string $script, int &$offset, array $variables): array
    {
        return self::read($script, $offset, $variables);
    }

    /**
     * @param array<string, string>|null $variables null outside scripts
     *
     * @return list<Token>
     */
    private static function read(string $line, int &$offset, ?array $variables): array
    {
        $tokens = [];
        $length = \strlen($line);
        $spaces = $variables === null ? " \t\r\n" : " \t\r";

        while (true) {
            $offset += strspn($line, $spaces, $offset);
            if ($offset < $length && $line[$offset] === '#') {
                $offset += $variables === null ? $length - $offset : strcspn($line, "\n", $offset);
            }
            if ($offset >= $length) {
                return $tokens;
            }
            if ($variables !== null && $line[$offset] === "\n") {
                ++$offset;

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
                    $value .= self::quoted($line, $offset, $variables);
                } else {
                    $plain = strcspn($line, " \t\r\n\"'", $offset);
                    $value .= self::replaceVariables(substr($line, $offset, $plain), $variables);
                    $offset += $plain;
                }
            }
            $tokens[] = new Token($value, $name);
        }
    }

    /**
     * @param array<string, string>|null $variables
     */
    private static function quoted(string $line, int &$offset, ?array $variables): string
    {
        $pattern = $line[$offset] === '"' ? '/\G"((?:[^"\\\\]|\\\\.)*+)"/s' : "/\\G'([^']*+)'/";
        if (preg_match($pattern, $line, $match, 0, $offset) !== 1) {
            $lineStart = (int) strrpos("\n" . substr($line, 0, $offset), "\n");
            throw new CommandError(\sprintf('The quote opened at character %d is not closed.', mb_strlen(substr($line, $lineStart, $offset - $lineStart)) + 1));
        }
        $isDouble = $line[$offset] === '"';
        $offset += \strlen($match[0]);

        if (!$isDouble) {
            return $match[1];
        }

        $value = '';
        foreach (preg_split('/(\\\\.)/s', $match[1], flags: \PREG_SPLIT_DELIM_CAPTURE) ?: [] as $index => $part) {
            $value .= $index % 2 === 0 ? self::replaceVariables($part, $variables) : match (true) {
                $part === '\n' => "\n",
                $part === '\t' => "\t",
                $part === '\"', $part === '\\\\' => $part[1],
                $part === '\$' && $variables !== null => '$',
                default => $part,
            };
        }

        return $value;
    }

    /**
     * @param array<string, string>|null $variables
     */
    private static function replaceVariables(string $text, ?array $variables): string
    {
        return $variables === null ? $text : (string) preg_replace_callback(
            '/\$([a-z][a-z0-9_]*)/',
            static fn(array $match): string => $variables[$match[1]] ?? throw new CommandError(\sprintf(
                'The variable $%s has no value yet. Set it first, or write \$ in double quotes for a dollar sign.',
                $match[1],
            )),
            $text,
        );
    }
}
