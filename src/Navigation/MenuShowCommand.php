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

final readonly class MenuShowCommand implements Command
{
    public function __construct(private Menus $menus) {}

    public function definition(): Definition
    {
        return new Definition('menu.show', 'menu show {menu}', 'Lists the items of a menu', 'menu.read', [
            new Parameter('menu', ParameterType::Name, 'Name of the menu'),
        ], readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $menu = $this->menus->get($arguments->text('menu'));
        $rows = [];
        foreach ($menu->items as $index => $item) {
            $rows[] = ['item' => $index + 1, 'label' => $item->label, 'address' => $item->address];
        }

        return new Outcome($rows === [] ? \sprintf('The menu "%s" has no items yet.', $menu->name) : '', $rows);
    }
}
