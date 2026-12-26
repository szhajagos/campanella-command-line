<?php

declare(strict_types=1);

namespace Campanella\News;

use Campanella\Command\Arguments;
use Campanella\Command\CommandError;

/**
 * Checks the settings that "source create" and "source set" have in common.
 */
final class SourceOptions
{
    /** Where webhooks send their news, followed by the name of the source. */
    public const string WEBHOOKS = '/hooks/';

    private const int MAXIMUM_TITLE = 100;
    private const int MAXIMUM_ADDRESS = 1000;

    /**
     * @param Source|null $source as it is now, if it exists
     *
     * @return array<string, string|int> only the settings that were given, by column
     */
    public static function given(Arguments $arguments, SourceType $type, ?Source $source = null): array
    {
        $values = [];
        $title = $arguments->optionalText('title');
        if ($title !== null) {
            $values['title'] = PlainText::line($title);
            if ($values['title'] === '' || mb_strlen($values['title']) > self::MAXIMUM_TITLE) {
                throw new CommandError(\sprintf('The title must be 1 to %d characters long.', self::MAXIMUM_TITLE));
            }
        }

        $address = $arguments->optionalText('address');
        if ($address !== null) {
            $values['address'] = match ($type) {
                SourceType::Webhook => throw new CommandError('A webhook has no address: the other system sends its news here.'),
                SourceType::Mail => self::sender($address),
                default => self::page($address),
            };
        }

        $minutes = $arguments->optionalInteger('minutes');
        if ($minutes !== null) {
            self::only($type->isFetched(), 'minutes', $type);
            $values['minutes'] = $minutes >= 10 && $minutes <= 1440 ? $minutes : throw new CommandError('The minutes must be between 10 and 1440.');
        }

        $header = $arguments->optionalText('header');
        if ($header !== null) {
            self::only($type->isFetched(), 'header', $type);
            if ($header !== '' && preg_match('/^(?!host:|content-|transfer-|connection:)[a-z][a-z0-9-]*: ?[\x20-\x7E]+$/Di', $header) !== 1 || \strlen($header) > 255) {
                throw new CommandError('The header is a line such as "X-Api-Key: {key}".');
            }
            $values['header'] = $header;
        }

        $fields = $arguments->optionalText('fields');
        if ($fields !== null) {
            self::only(\in_array($type, [SourceType::Json, SourceType::Webhook, SourceType::Page], true), 'fields', $type);
            self::checkLink(Fields::parse($fields), $type);
            $values['fields'] = \strlen($fields) <= 1000 ? trim($fields) : throw new CommandError('The fields can be at most 1000 characters long.');
        }

        // A key must not travel where others can read it.
        $address = (string) ($values['address'] ?? $source->address ?? '');
        if (str_contains($address . ($values['header'] ?? $source->header ?? ''), '{key}') && !str_starts_with($address, 'https://')) {
            throw new CommandError('A source with a key needs an address that starts with https://.');
        }

        return $values;
    }

    /**
     * What is left to do after the source was added.
     *
     * @param array<string, string|int> $values
     */
    public static function nextStep(string $name, SourceType $type, array $values): string
    {
        return match (true) {
            $type === SourceType::Webhook => \sprintf('It gets its news at %s%s and needs a key. On the server: bin/campanella source:key %2$s', self::WEBHOOKS, $name),
            $type === SourceType::Mail => \sprintf('The mail server has to hand over the letters to: bin/campanella news:receive %s', $name),
            str_contains(implode(' ', $values), '{key}') => \sprintf('It needs a key. On the server: bin/campanella source:key %s', $name),
            default => \sprintf('The scheduled task fetches it at its next run. To see how it went: source show %s', $name),
        };
    }

    private static function only(bool $fits, string $argument, SourceType $type): void
    {
        if (!$fits) {
            throw new CommandError(\sprintf('A source of the type %s has no "%s".', $type->value, $argument));
        }
    }

    /**
     * @param array<string, string> $fields
     */
    private static function checkLink(array $fields, SourceType $type): void
    {
        $link = $fields['link'] ?? '';
        $isAddress = preg_match('~^(?:/|https?://)~', $link) === 1;
        $hasParts = preg_match('/^[^{}]*(?:\{[\w-]+(?:\.[\w-]+)*\}[^{}]*)+$/Du', $link) === 1;
        if ($type !== SourceType::Page) {
            if ($isAddress && !$hasParts) {
                throw new CommandError('A "link" that is an address needs a part of the item in it, such as link=/news/{slug}.');
            }

            return;
        }
        if ($fields === []) {
            return;
        }
        if (!$isAddress || !$hasParts && (!str_contains($link, '*') || strpbrk($link, '{}') !== false)) {
            throw new CommandError('For a page, "link" says which links are news, such as link=/news/*, or how to build them from a list in JSON, such as link=/news/{slug}.');
        }
        if (isset($fields['items']) || !$hasParts && \count($fields) > 1) {
            throw new CommandError('For a page there is only "link", and with {parts} in it also title, text, time and id.');
        }
    }

    private static function page(string $address): string
    {
        $address = trim($address);
        // The placeholder stays readable; everything else gets the form of an address.
        $parts = array_map(static fn(string $part): string => (string) preg_replace_callback(
            '/[^\x21-\x7E]|["<>\\\\^`{|}]/',
            static fn(array $match): string => rawurlencode($match[0]),
            $part,
        ), explode('{key}', explode('#', $address)[0]));
        $address = implode('{key}', $parts);
        if (\strlen($address) > self::MAXIMUM_ADDRESS || preg_match('~^https?://(?:[a-z0-9-]+\.)+[a-z][a-z0-9-]*(?::\d+)?(?:[/?]|$)~Di', $address) !== 1) {
            throw new CommandError('The address starts with https:// or http:// and has the name of a public site, such as https://example.com/rss.');
        }

        return $address;
    }

    private static function sender(string $address): string
    {
        $address = strtolower(trim($address));

        return \strlen($address) <= 255 && preg_match('/^[^\s@<>"]*@(?:[a-z0-9-]+\.)+[a-z][a-z0-9-]*$/D', $address) === 1
            ? $address
            : throw new CommandError('For mail the address is that of the sender, such as news@example.com, or @example.com for everyone there.');
    }
}
