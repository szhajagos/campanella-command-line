<?php

declare(strict_types=1);

namespace Campanella\Navigation;

use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\CommandError;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class MenuItemSetCommand implements Command
{
    public function __construct(private Menus $menus) {}

    public function definition(): Definition
    {
        return new Definition('menu.set-item', 'menu {menu} set-item {item}', 'Changes an item of a menu', 'menu.edit', [
            new Parameter('menu', ParameterType::Name, 'Name of the menu'),
            new Parameter('item', ParameterType::Integer, 'Number of the item, starting from 1'),
            new Parameter('label', ParameterType::Text, 'What visitors read', required: false),
            new Parameter('address', ParameterType::Text, 'Where it leads', required: false),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $menu = $this->menus->get($arguments->text('menu'));
        $number = $arguments->integer('item');
        $item = $menu->item($number);
        $options = MenuItemOptions::given($arguments);
        if ($options === []) {
            throw new CommandError('Give at least one of label and address.');
        }
        $context->changes->put(Menus::ITEM_TABLE, ['id' => $item->id], $options);

        return new Outcome(\sprintf('Item %d of the menu "%s" is changed.', $number, $menu->name));
    }
}
