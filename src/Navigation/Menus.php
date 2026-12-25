<?php

declare(strict_types=1);

namespace Campanella\Navigation;

use Campanella\Command\CommandError;
use Doctrine\DBAL\Connection;

/**
 * Reads menus. Changes are made by the commands.
 */
final readonly class Menus
{
    public const string TABLE = 'menu';
    public const string ITEM_TABLE = 'menu_item';

    public function __construct(private Connection $connection) {}

    /**
     * @return list<string>
     */
    public function names(): array
    {
        /** @var list<string> $names */
        $names = $this->connection->fetchFirstColumn('SELECT name FROM menu ORDER BY name');

        return $names;
    }

    /**
     * @throws CommandError when it does not exist
     */
    public function get(string $name): Menu
    {
        if ($this->connection->fetchOne('SELECT 1 FROM menu WHERE name = ?', [$name]) === false) {
            throw new CommandError(\sprintf('There is no menu named "%s". Try: menu list', $name));
        }
        /** @var list<array{id: int, label: string, address: string}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT id, label, address FROM menu_item WHERE menu = ? ORDER BY position, id',
            [$name],
        );

        return new Menu($name, array_map(
            static fn(array $row): MenuItem => new MenuItem($row['id'], $row['label'], $row['address']),
            $rows,
        ));
    }
}
