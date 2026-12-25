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

final readonly class MenuItemRemoveCommand implements Command
{
    public function __construct(private Menus $menus) {}

    public function definition(): Definition
    {
        return new Definition('menu.remove-item', 'menu {menu} remove-item {item}', 'Removes an item from a menu', 'menu.edit', [
            new Parameter('menu', ParameterType::Name, 'Name of the menu'),
            new Parameter('item', ParameterType::Integer, 'Number of the item, starting from 1'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $menu = $this->menus->get($arguments->text('menu'));
        $item = $menu->item($arguments->integer('item'));
        $context->changes->delete(Menus::ITEM_TABLE, ['id' => $item->id]);

        return new Outcome(\sprintf('"%s" is removed from the menu "%s".', $item->label, $menu->name));
    }
}
