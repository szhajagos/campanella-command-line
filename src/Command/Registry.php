<?php

declare(strict_types=1);

namespace Campanella\Command;

/**
 * Knows every command and turns the text and JSON forms into invocations.
 */
final class Registry
{
    /** @var array<string, Command> */
    private array $commands = [];

    /** @var array<string, Definition> */
    public private(set) array $definitions = [];

    public function add(Command ...$commands): void
    {
        foreach ($commands as $command) {
            $definition = $command->definition();
            if (isset($this->commands[$definition->name])) {
                throw new \LogicException(\sprintf('The command "%s" is defined twice.', $definition->name));
            }
            $this->commands[$definition->name] = $command;
            $this->definitions[$definition->name] = $definition;
        }
        ksort($this->definitions);
    }

    public function fromText(string $line): Invocation
    {
        return $this->fromTokens(Tokenizer::tokenize($line));
    }

    public function fromJson(string $json): Invocation
    {
        try {
            $data = json_decode($json, true, 32, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new CommandError('The command is not valid JSON: ' . $exception->getMessage(), previous: $exception);
        }

        $name = \is_array($data) ? $data['command'] ?? null : null;
        $arguments = \is_array($data) ? $data['args'] ?? [] : null;
        if (!\is_array($data) || !\is_string($name) || !\is_array($arguments) || array_diff(array_keys($data), ['command', 'args']) !== []) {
            throw new CommandError('The JSON form is {"command": "name", "args": {"argument": "value"}}.');
        }

        $values = [];
        foreach ($arguments as $argument => $value) {
            $values[(string) $argument] = $value;
        }

        return $this->invoke($name, $values);
    }

    /**
     * @param list<Token> $tokens
     */
    public function fromTokens(array $tokens): Invocation
    {
        $words = [];
        $named = [];
        foreach ($tokens as $token) {
            if ($token->name === null) {
                $words[] = $token->value;
            } elseif (\array_key_exists($token->name, $named)) {
                throw new CommandError(\sprintf('The argument "%s" is given twice.', $token->name));
            } else {
                $named[$token->name] = $token->value;
            }
        }
        if ($words === []) {
            throw new CommandError('No command given. Try: help');
        }

        // Literal words win over parameters, so the match with the most of them is the best.
        $best = null;
        $positional = [];
        $bestLiterals = 0;
        foreach ($this->definitions as $definition) {
            $match = self::match($definition, $words);
            if ($match !== null && \count($words) - \count($match) > $bestLiterals) {
                $best = $definition;
                $positional = $match;
                $bestLiterals = \count($words) - \count($match);
            }
        }
        if ($best === null) {
            throw $this->unknown(implode(' ', $words), $words[0]);
        }

        $twice = array_key_first(array_intersect_key($positional, $named));
        if ($twice !== null) {
            throw new CommandError(\sprintf('The argument "%s" is given twice.', $twice));
        }

        return $this->invoke($best->name, [...$positional, ...$named]);
    }

    /**
     * @param array<string, mixed> $values
     */
    private function invoke(string $name, array $values): Invocation
    {
        $definition = $this->definitions[$name] ?? throw $this->unknown($name, explode('.', $name)[0]);

        return new Invocation($this->commands[$name], $definition, $definition->validate($values));
    }

    /**
     * @param list<string> $words
     *
     * @return array<string, string>|null the values of the parameters, or null if the words do not fit
     */
    private static function match(Definition $definition, array $words): ?array
    {
        if (\count($words) > \count($definition->pattern)) {
            return null;
        }

        $values = [];
        foreach ($definition->pattern as $index => $expected) {
            $parameter = Definition::placeholder($expected);
            $word = $words[$index] ?? null;
            if ($parameter === null) {
                if ($word !== $expected) {
                    return null;
                }
            } elseif ($word !== null) {
                $values[$parameter] = $word;
            }
        }

        return $values;
    }

    private function unknown(string $given, string $firstWord): CommandError
    {
        $similar = array_filter(
            $this->definitions,
            static fn(Definition $definition): bool => $definition->pattern[0] === $firstWord,
        );
        $hint = $similar === []
            ? 'Try: help'
            : "Did you mean one of these?\n" . implode("\n", array_map(static fn(Definition $definition): string => '  ' . $definition->usage(), $similar));

        return new CommandError(\sprintf("Unknown command: %s\n%s", $given, $hint));
    }
}
