<?php

declare(strict_types=1);

namespace Campanella\Command;

/**
 * Runs text as people type it: one line is a command, several lines are a script.
 */
final readonly class Runner
{
    public function __construct(private Registry $registry, private CommandBus $bus) {}

    /**
     * @return list<Execution>
     *
     * @throws CommandError
     */
    public function run(string $input, Actor $actor, bool $dryRun = false): array
    {
        $input = self::clean($input);

        return self::isScript($input)
            ? $this->bus->dispatchScript(Script::parse($input, $this->registry), $actor, $dryRun)
            : [$this->bus->dispatch($this->registry->fromText($input), $actor, $dryRun)];
    }

    /**
     * @return list<Invocation> what the text would run
     *
     * @throws CommandError when it is not valid
     */
    public function parse(string $input): array
    {
        $input = self::clean($input);

        return self::isScript($input)
            ? array_column(Script::parse($input, $this->registry), 'invocation')
            : [$this->registry->fromText($input)];
    }

    public static function clean(string $input): string
    {
        return trim(str_replace("\r\n", "\n", $input));
    }

    private static function isScript(string $input): bool
    {
        return str_contains($input, "\n");
    }
}
