<?php

declare(strict_types=1);

namespace Campanella\News;

use Campanella\Site\Setting;
use Campanella\Site\Settings;
use Doctrine\DBAL\Connection;

/**
 * Takes in what the sources send: skips what is here already and finds the duplicates.
 *
 * This is not a command. News waits for a decision and changes nothing that visitors see.
 */
final readonly class Inbox
{
    /** Some feeds hold their whole history. */
    private const int MAXIMUM_AT_ONCE = 200;
    /** How far back a news item is compared with others. */
    private const int COMPARED_DAYS = 3;
    private const int COMPARED_ITEMS = 3000;

    public function __construct(private Connection $connection, private Settings $settings) {}

    /**
     * @param list<Incoming> $items
     *
     * @return int how many of them are new
     */
    public function take(Source $source, array $items): int
    {
        usort($items, static fn(Incoming $a, Incoming $b): int => $b->publishedAt <=> $a->publishedAt);
        $oldest = new \DateTimeImmutable('now', new \DateTimeZone('UTC'))->modify(\sprintf('-%d days', $this->daysToKeep()));
        $items = array_filter($items, static fn(Incoming $item): bool => $item->publishedAt >= $oldest);
        $items = array_reverse(\array_slice($items, 0, self::MAXIMUM_AT_ONCE));

        // A link that several items share, such as a live blog, does not tell them apart.
        $uses = array_count_values(array_column($items, 'link'));
        $new = 0;
        $recent = null;
        foreach ($items as $item) {
            $isOwnLink = $item->link !== '' && $uses[$item->link] === 1;
            $hash = hash('sha256', match (true) {
                $item->id !== '' => $item->id,
                $isOwnLink => $item->link,
                default => $item->link . "\n" . $item->title,
            });
            if ($this->isKnown($source, $hash, $item)) {
                continue;
            }

            $recent ??= $this->recent();
            $print = new Fingerprint($item->title, $item->text, $item->publishedAt);
            $linkHash = $isOwnLink ? Link::identity($item->link) : null;
            $original = $this->original($source, $print, $linkHash, $recent);
            $id = $this->add($source, $item, $hash, $linkHash, $original['id'] ?? null);
            if ($id !== null) {
                $recent[] = [$original['id'] ?? $id, [$source->name, $original['source'] ?? $source->name], $print];
                ++$new;
            }
        }

        return $new;
    }

    /**
     * Removes news that is too old. What an article is based on stays noted in the article.
     */
    public function clean(): int
    {
        return (int) $this->connection->executeStatement(
            'DELETE FROM news WHERE seen_at < UTC_TIMESTAMP() - INTERVAL ' . $this->daysToKeep() . ' DAY',
        );
    }

    private function daysToKeep(): int
    {
        return (int) $this->settings->all()[Setting::NewsKeepDays->value];
    }

    /**
     * Notes that a known item is still in the feed, so that it is not removed and taken for a new one again.
     */
    private function isKnown(Source $source, string $hash, Incoming $item): bool
    {
        /** @var array{id: int, title: string, content: string}|false $known */
        $known = $this->connection->fetchAssociative('SELECT id, title, content FROM news WHERE source = ? AND item_hash = ?', [$source->name, $hash]);
        if ($known === false) {
            return false;
        }
        $now = gmdate('Y-m-d H:i:s');
        $isCorrected = [$known['title'], $known['content']] !== [$item->title, $item->text];
        $this->connection->update('news', [
            'seen_at' => $now,
            ...($isCorrected ? ['title' => $item->title, 'content' => $item->text, 'corrected_at' => $now] : []),
        ], ['id' => $known['id']]);

        return true;
    }

    /**
     * @return list<array{int, array{string, string}, Fingerprint}> the number of the original, the sources of the item and the original, and the words
     */
    private function recent(): array
    {
        /** @var list<array{id: int, source: string, original_source: string, title: string, start: string, published_at: string}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT COALESCE(o.id, n.id) AS id, n.source, COALESCE(o.source, n.source) AS original_source, n.title, n.published_at, LEFT(n.content, 1000) AS start
             FROM news n JOIN news_state s ON s.news_id = n.id LEFT JOIN news o ON o.id = s.duplicate_of
             WHERE n.received_at >= UTC_TIMESTAMP() - INTERVAL ' . self::COMPARED_DAYS . ' DAY
             ORDER BY n.id DESC LIMIT ' . self::COMPARED_ITEMS,
        );

        return array_map(static fn(array $row): array => [
            $row['id'],
            [$row['source'], $row['original_source']],
            new Fingerprint($row['title'], $row['start'], new \DateTimeImmutable($row['published_at'], new \DateTimeZone('UTC'))),
        ], $rows);
    }

    /**
     * @param list<array{int, array{string, string}, Fingerprint}> $recent
     *
     * @return array{id: int, source: string}|null
     */
    private function original(Source $source, Fingerprint $print, ?string $linkHash, array $recent): ?array
    {
        if ($linkHash !== null) {
            /** @var array{id: int, source: string}|false $same */
            $same = $this->connection->fetchAssociative(
                'SELECT COALESCE(o.id, n.id) AS id, COALESCE(o.source, n.source) AS source
                 FROM news n JOIN news_state s ON s.news_id = n.id LEFT JOIN news o ON o.id = s.duplicate_of WHERE n.link_hash = ? ORDER BY n.id LIMIT 1',
                [$linkHash],
            );
            if ($same !== false) {
                return $same;
            }
        }

        // What one source tells twice is meant to be two items.
        $like = array_find(
            $recent,
            static fn(array $other): bool => !\in_array($source->name, $other[1], true) && $print->isLike($other[2]),
        );

        return $like === null ? null : ['id' => $like[0], 'source' => $like[1][1]];
    }

    /**
     * @return int|null null if the same item has just arrived on another way
     */
    private function add(Source $source, Incoming $item, string $hash, ?string $linkHash, ?int $original): ?int
    {
        $now = gmdate('Y-m-d H:i:s');

        return $this->connection->transactional(function () use ($source, $item, $hash, $linkHash, $original, $now): ?int {
            $added = $this->connection->executeStatement(
                'INSERT IGNORE INTO news (source, item_hash, title, content, link, link_hash, published_at, received_at, seen_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$source->name, $hash, $item->title, $item->text, $item->link, $linkHash, $item->publishedAt->format('Y-m-d H:i:s'), $now, $now],
            );
            if ($added === 0) {
                return null;
            }
            $id = (int) $this->connection->lastInsertId();
            $this->connection->insert(Reports::STATE_TABLE, ['news_id' => $id, 'duplicate_of' => $original]);

            return $id;
        });
    }
}
