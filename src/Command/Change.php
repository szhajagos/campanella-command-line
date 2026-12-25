<?php

declare(strict_types=1);

namespace Campanella\Command;

/**
 * One database row before and after a command. Null means that the row does not exist.
 *
 * @phpstan-type Row array<string, string|int|float|null>
 */
final readonly class Change implements \JsonSerializable
{
    /**
     * @param array<string, string|int> $key
     * @param Row|null                  $before
     * @param Row|null                  $after
     */
    public function __construct(
        public string $table,
        public array $key,
        public ?array $before,
        public ?array $after,
    ) {}

    public function inverse(): self
    {
        return new self($this->table, $this->key, $this->after, $this->before);
    }

    public function describe(): string
    {
        $row = $this->table . ' ' . implode(', ', $this->key);
        if ($this->before === null) {
            return "create $row " . self::json($this->after);
        }
        if ($this->after === null) {
            return "delete $row " . self::json($this->before);
        }

        $before = $after = [];
        foreach ($this->after as $column => $value) {
            if ($value !== ($this->before[$column] ?? null)) {
                $before[$column] = $this->before[$column] ?? null;
                $after[$column] = $value;
            }
        }

        return "update $row " . self::json($before) . ' -> ' . self::json($after);
    }

    /**
     * @return array{table: string, key: array<string, string|int>, before: Row|null, after: Row|null}
     */
    public function jsonSerialize(): array
    {
        return ['table' => $this->table, 'key' => $this->key, 'before' => $this->before, 'after' => $this->after];
    }

    /**
     * @return list<self>
     */
    public static function listFromJson(string $json): array
    {
        /** @var list<array{table: string, key: array<string, string|int>, before: Row|null, after: Row|null}> $items */
        $items = json_decode($json, true, flags: \JSON_THROW_ON_ERROR);

        return array_map(
            static fn(array $item): self => new self($item['table'], $item['key'], $item['before'], $item['after']),
            $items,
        );
    }

    /**
     * @param Row|null $row
     */
    private static function json(?array $row): string
    {
        return json_encode($row, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
    }
}
