<?php

declare(strict_types=1);

namespace Campanella\Layout;

use Campanella\Command\ChangeRecorder;
use Campanella\Command\CommandError;

/**
 * Puts things that follow each other into a new order.
 */
final class Siblings
{
    /**
     * @param list<int> $others   ids of the siblings in their present order, without the moved one
     * @param int|null  $position the new place, starting from 1; null means the end
     */
    public static function place(string $table, int $id, array $others, ?int $position, ChangeRecorder $changes): void
    {
        $last = \count($others) + 1;
        $position ??= $last;
        if ($position < 1 || $position > $last) {
            throw new CommandError(\sprintf('The position must be between 1 and %d.', $last));
        }

        array_splice($others, $position - 1, 0, [$id]);
        foreach ($others as $index => $sibling) {
            $changes->put($table, ['id' => $sibling], ['position' => $index + 1]);
        }
    }

    /**
     * @param list<int> $ids
     *
     * @return list<int>
     */
    public static function without(int $id, array $ids): array
    {
        return array_values(array_filter($ids, static fn(int $other): bool => $other !== $id));
    }
}
