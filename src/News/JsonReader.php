<?php

declare(strict_types=1);

namespace Campanella\News;

/**
 * Finds news in the answer of an API, in a JSON feed or in what a webhook received.
 */
final class JsonReader
{
    /**
     * @param array<string, string> $fields where the parts are; the usual names are tried for the rest
     *
     * @return list<Incoming>
     *
     * @throws UnreadableNews
     */
    public static function read(string $json, array $fields, string $base = ''): array
    {
        $data = json_decode($json, true, 64);
        if (!\is_array($data)) {
            throw new UnreadableNews('This is not valid JSON with a list of news.');
        }

        $items = [];
        foreach (self::items($data, $fields) as $item) {
            if (!\is_array($item)) {
                continue;
            }
            $incoming = new Incoming(
                self::part($item, 'id', $fields),
                self::part($item, 'title', $fields),
                self::part($item, 'text', $fields),
                self::part($item, 'link', $fields),
                self::part($item, 'time', $fields),
                $base,
            );
            if ($incoming->title !== '') {
                $items[] = $incoming;
            }
        }
        if ($items === [] && !self::isEmptyList($data, $fields)) {
            throw new UnreadableNews('No news was found in the JSON. Say where it is, such as fields="items=data.articles title=headline link=url".');
        }

        return $items;
    }

    /**
     * @param array<mixed>          $data
     * @param array<string, string> $fields
     *
     * @return array<mixed>
     */
    private static function items(array $data, array $fields): array
    {
        if (isset($fields['items'])) {
            $items = self::at($data, $fields['items']);

            return \is_array($items) ? $items : [];
        }
        if (array_is_list($data)) {
            return $data;
        }
        foreach (Fields::USUAL['items'] as $name) {
            if (\is_array($data[$name] ?? null) && array_is_list($data[$name])) {
                return $data[$name];
            }
        }

        // A single item, as webhooks usually send it.
        return [$data];
    }

    /**
     * @param array<mixed>          $data
     * @param array<string, string> $fields
     */
    private static function isEmptyList(array $data, array $fields): bool
    {
        return isset($fields['items']) ? self::at($data, $fields['items']) === [] : self::items($data, $fields) === [];
    }

    /**
     * @param array<mixed>          $item
     * @param array<string, string> $fields
     */
    private static function part(array $item, string $part, array $fields): string
    {
        foreach (isset($fields[$part]) ? [$fields[$part]] : Fields::USUAL[$part] as $path) {
            $value = self::at($item, $path);
            if (\is_string($value) && trim($value) !== '' || \is_int($value)) {
                return (string) $value;
            }
        }

        return '';
    }

    /**
     * @param array<mixed> $data
     */
    private static function at(array $data, string $path): mixed
    {
        $value = $data;
        foreach (explode('.', $path) as $step) {
            if (!\is_array($value)) {
                return null;
            }
            $value = $value[$step] ?? null;
        }

        return $value;
    }
}
