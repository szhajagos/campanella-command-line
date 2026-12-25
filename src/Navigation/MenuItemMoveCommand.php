<?php

declare(strict_types=1);

namespace Campanella\Navigation;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;
use Campanella\Layout\Siblings;

final readonly class MenuItemMoveCommand implements Command
{
    public function __construct(private Menus $menus) {}

    public function definition(): Definition
    {
        return new Definition('menu.move-item', 'menu {menu} move-item {item}', 'Moves an item of a menu', 'menu.edit', [
            new Parameter('menu', ParameterType::Name, 'Name of the menu'),
            new Parameter('item', ParameterType::Integer, 'Number of the item, starting from 1'),
            new Parameter('position', ParameterType::Integer, 'The new place, starting from 1'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $menu = $this->menus->get($arguments->text('menu'));
        $item = $menu->item($arguments->integer('item'));
        $position = $arguments->integer('position');
        Siblings::place(Menus::ITEM_TABLE, $item->id, Siblings::without($item->id, array_column($menu->items, 'id')), $position, $context->changes);

        return new Outcome(\sprintf('"%s" is now item %d of the menu "%s".', $item->label, $position, $menu->name));
    }
}
