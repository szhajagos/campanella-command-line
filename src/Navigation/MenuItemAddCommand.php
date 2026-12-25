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

final readonly class MenuItemAddCommand implements Command
{
    public function __construct(private Menus $menus) {}

    public function definition(): Definition
    {
        return new Definition('menu.add-item', 'menu {menu} add-item', 'Adds an item to a menu', 'menu.edit', [
            new Parameter('menu', ParameterType::Name, 'Name of the menu'),
            new Parameter('label', ParameterType::Text, 'What visitors read'),
            new Parameter('address', ParameterType::Text, 'Where it leads, such as /news or https://example.com'),
            new Parameter('position', ParameterType::Integer, 'The place, starting from 1; the end by default', required: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $menu = $this->menus->get($arguments->text('menu'));
        $id = $context->changes->createWithId(Menus::ITEM_TABLE, [
            'menu' => $menu->name,
            ...MenuItemOptions::given($arguments),
            'position' => \count($menu->items) + 1,
        ]);
        Siblings::place(Menus::ITEM_TABLE, $id, array_column($menu->items, 'id'), $arguments->optionalInteger('position'), $context->changes);

        return new Outcome(\sprintf('"%s" is added to the menu "%s".', $arguments->text('label'), $menu->name));
    }
}
