<?php

declare(strict_types=1);

namespace Campanella\Content;

/**
 * A source that an article is based on. It is part of the revision, so it outlives the news item.
 */
final readonly class Origin implements \JsonSerializable
{
    /**
     * @param string   $title of the original; empty if it is not known
     * @param string   $link  empty if there is none, such as for a letter
     * @param int|null $news  number of the news item
     */
    public function __construct(
        public string $name,
        public string $title,
        public string $link,
        public ?int $news = null,
    ) {}

    /**
     * @return list<self>
     */
    public static function listFromJson(string $json): array
    {
        /** @var list<array{name: string, title: string, link: string, news: int|null}> $items */
        $items = json_decode($json, true, flags: \JSON_THROW_ON_ERROR);

        return array_map(static fn(array $item): self => new self($item['name'], $item['title'], $item['link'], $item['news']), $items);
    }

    /**
     * @return array{name: string, title: string, link: string, news: int|null}
     */
    public function jsonSerialize(): array
    {
        return ['name' => $this->name, 'title' => $this->title, 'link' => $this->link, 'news' => $this->news];
    }

    public function describe(): string
    {
        return trim($this->name . ' ' . $this->link);
    }
}
