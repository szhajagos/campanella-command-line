<?php

declare(strict_types=1);

namespace Campanella\Console;

use Campanella\Command\Execution;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Shows what a command did.
 */
final class ExecutionPrinter
{
    public static function print(Execution $execution, SymfonyStyle $io): void
    {
        $outcome = $execution->outcome;
        if ($execution->dryRun) {
            foreach ($execution->changes as $change) {
                $io->writeln(' ' . OutputFormatter::escape($change->describe()));
            }
        }
        if ($outcome->message !== '') {
            $prefix = $execution->logId === null ? '' : \sprintf('#%d ', $execution->logId);
            $io->writeln(' ' . OutputFormatter::escape($prefix . $outcome->message));
        }
        if ($outcome->rows !== []) {
            $io->table(
                array_keys($outcome->rows[0]),
                array_map(
                    static fn(array $row): array => array_map(
                        static fn(string|int $cell): string => OutputFormatter::escape((string) $cell),
                        array_values($row),
                    ),
                    $outcome->rows,
                ),
            );
        }
    }
}
