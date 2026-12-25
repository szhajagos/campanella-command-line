<?php

declare(strict_types=1);

namespace Campanella\Layout;

use Campanella\Command\Arguments;
use Campanella\Command\CommandError;
use Campanella\Content\ContentQuery;
use Campanella\Content\Selection;

/**
 * Checks what "block create" and "block set" say about the inside of a block.
 */
final class BlockOptions
{
    /**
     * @return array<string, string|int|null> by column
     */
    public static function check(BlockType $type, Arguments $arguments): array
    {
        [$needed, $allowed] = match ($type) {
            BlockType::Text, BlockType::Html => ['content', ['content']],
            BlockType::List => ['show', ['show', 'limit']],
            BlockType::Content => [null, []],
        };
        foreach (['content', 'show', 'limit'] as $name) {
            if (isset($arguments->values[$name]) && !\in_array($name, $allowed, true)) {
                throw new CommandError(\sprintf('A block of type %s has no "%s".', $type->value, $name));
            }
        }
        if ($needed !== null && !isset($arguments->values[$needed])) {
            throw new CommandError(\sprintf('A block of type %s needs "%s".', $type->value, $needed));
        }
        if ($type !== BlockType::List) {
            return ['content' => BlockContent::check($arguments->optionalText('content') ?? '')];
        }

        $selection = Selection::fromArguments($arguments);
        if ($selection->query === ContentQuery::Article) {
            throw new CommandError('A list block cannot show a single article. That is what the content block and "route bind" are for.');
        }

        return ['content' => '', ...$selection->columns()];
    }
}
