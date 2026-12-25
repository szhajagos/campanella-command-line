<?php

declare(strict_types=1);

namespace Campanella\Navigation;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;

final readonly class MenuListCommand implements Command
{
    public function __construct(private Menus $menus) {}

    public function definition(): Definition
    {
        return new Definition('menu.list', 'menu list', 'Lists the menus', 'menu.read', readOnly: true);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $rows = array_map(fn(string $name): array => [
            'menu' => $name,
            'items' => implode(', ', array_column($this->menus->get($name)->items, 'label')),
        ], $this->menus->names());

        return new Outcome($rows === [] ? 'There are no menus yet. Try: menu create main' : '', $rows);
    }
}
