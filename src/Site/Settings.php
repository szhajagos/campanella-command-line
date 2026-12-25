<?php

declare(strict_types=1);

namespace Campanella\Site;

use Doctrine\DBAL\Connection;

final readonly class Settings
{
    public const string TABLE = 'setting';

    public function __construct(private Connection $connection) {}

    /**
     * @return array<string, string> every setting with its value or default
     */
    public function all(): array
    {
        /** @var array<string, string> $stored */
        $stored = $this->connection->fetchAllKeyValue('SELECT name, value FROM ' . self::TABLE);

        $values = [];
        foreach (Setting::cases() as $setting) {
            $values[$setting->value] = $stored[$setting->value] ?? $setting->default();
        }

        return $values;
    }
}
