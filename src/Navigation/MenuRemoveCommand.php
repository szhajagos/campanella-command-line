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

final readonly class MenuRemoveCommand implements Command
{
    public function __construct(private Menus $menus) {}

    public function definition(): Definition
    {
        return new Definition('menu.remove', 'menu remove {menu}', 'Removes a menu with its items', 'menu.edit', [
            new Parameter('menu', ParameterType::Name, 'Name of the menu'),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $menu = $this->menus->get($arguments->text('menu'));
        foreach ($menu->items as $item) {
            $context->changes->delete(Menus::ITEM_TABLE, ['id' => $item->id]);
        }
        $context->changes->delete(Menus::TABLE, ['name' => $menu->name]);

        return new Outcome(\sprintf('The menu "%s" is removed.', $menu->name));
    }
}
