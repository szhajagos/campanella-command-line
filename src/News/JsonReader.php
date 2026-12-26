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
     * Finds lists of news wherever they are in the JSON that a web page carries.
     *
     * @param array<string, string> $fields with a "link" that has {parts}
     *
     * @return list<Incoming> nothing if there is no such list
     */
    public static function embedded(string $json, array $fields, string $base): array
    {
        $data = json_decode($json, true);

        return \is_array($data) ? self::search($data, $fields, $base) : [];
    }

    /**
     * @param array<mixed>          $data
     * @param array<string, string> $fields
     *
     * @return list<Incoming>
     */
    private static function search(array $data, array $fields, string $base): array
    {
        $items = [];
        $hasTime = false;
        foreach ($data as $value) {
            if (!\is_array($value)) {
                continue;
            }
            $title = self::part($value, 'title', $fields);
            $link = self::part($value, 'link', $fields);
            if (array_is_list($data) && $title !== '' && $link !== '') {
                $time = self::part($value, 'time', $fields);
                $hasTime = $hasTime || $time !== '';
                $items[] = new Incoming(self::part($value, 'id', isset($fields['id']) ? $fields : ['id' => '-']), $title, self::part($value, 'text', $fields), $link, $time, $base);
            }
        }
        // Menus and categories look the same, but have no dates.
        if ($hasTime) {
            return $items;
        }
        $found = [];
        foreach ($data as $value) {
            if (\is_array($value)) {
                array_push($found, ...self::search($value, $fields, $base));
            }
        }

        return $found;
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
        if (str_contains($fields[$part] ?? '', '{')) {
            return self::filled($item, $fields[$part]);
        }
        foreach (isset($fields[$part]) ? [$fields[$part]] : Fields::USUAL[$part] as $path) {
            $value = self::at($item, $path);
            if (\is_string($value) && trim($value) !== '' || \is_int($value)) {
                return (string) $value;
            }
        }

        return '';
    }

    /**
     * @param array<mixed> $item
     *
     * @return string the address with the parts of the item in it; empty if one is missing
     */
    private static function filled(array $item, string $address): string
    {
        $isComplete = true;
        $filled = (string) preg_replace_callback('/\{([^{}]*)\}/', static function (array $match) use ($item, &$isComplete): string {
            $value = self::at($item, $match[1]);
            if (!\is_int($value) && (!\is_string($value) || trim($value) === '')) {
                $isComplete = false;

                return '';
            }

            return str_replace('%2F', '/', rawurlencode((string) $value));
        }, $address);

        return $isComplete ? $filled : '';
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
