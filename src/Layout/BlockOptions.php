<?php

declare(strict_types=1);

namespace Campanella\Layout;

use Campanella\Chart\Charts;
use Campanella\Command\Arguments;
use Campanella\Command\CommandError;
use Campanella\Content\ContentQuery;
use Campanella\Content\Selection;
use Campanella\Content\Tags;
use Campanella\Navigation\Menus;

/**
 * Checks what "block create" and "block set" say about the inside of a block.
 */
final readonly class BlockOptions
{
    public function __construct(private Tags $tags, private Menus $menus, private Charts $charts) {}

    /**
     * @return array<string, string|int|null> by column
     */
    public function check(BlockType $type, Arguments $arguments): array
    {
        [$needed, $allowed] = match ($type) {
            BlockType::Text, BlockType::Html => ['content', ['content']],
            BlockType::List => ['show', ['show', 'limit', 'tag']],
            BlockType::Menu => ['menu', ['menu']],
            BlockType::Chart => ['chart', ['chart']],
            BlockType::Content => [null, []],
        };
        foreach (['content', 'show', 'limit', 'tag', 'menu', 'chart'] as $name) {
            if (isset($arguments->values[$name]) && !\in_array($name, $allowed, true)) {
                throw new CommandError(\sprintf('A block of type %s has no "%s".', $type->value, $name));
            }
        }
        if ($needed !== null && !isset($arguments->values[$needed])) {
            throw new CommandError(\sprintf('A block of type %s needs "%s".', $type->value, $needed));
        }
        if ($type === BlockType::Menu) {
            return ['content' => '', 'menu' => $this->menus->get($arguments->text('menu'))->name];
        }
        if ($type === BlockType::Chart) {
            return ['content' => '', 'chart' => $this->charts->get($arguments->text('chart'))->name];
        }
        if ($type !== BlockType::List) {
            return ['content' => BlockContent::check($arguments->optionalText('content') ?? '')];
        }

        $selection = Selection::fromArguments($arguments, $this->tags);
        if ($selection->query !== ContentQuery::LatestNews) {
            throw new CommandError('A list block can only show latest-news. The rest depends on the address, see: help route.bind');
        }

        return ['content' => '', ...$selection->columns()];
    }
}
