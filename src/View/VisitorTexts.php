<?php

declare(strict_types=1);

namespace Campanella\View;

/**
 * The few words that the system itself says to visitors, in the language of the site.
 */
final class VisitorTexts
{
    private const string FALLBACK = 'en';

    private const array TEXTS = [
        'en' => [
            'ai.generated' => 'This article was written by artificial intelligence.',
            'ai.assisted' => 'This article was written with the help of artificial intelligence.',
            'ai.short' => 'AI',
            'chart.data' => 'The data in a table',
            'news.none' => 'There is no news here yet.',
            'sources.one' => 'Source',
            'sources.many' => 'Sources',
        ],
        'hu' => [
            'ai.generated' => 'Ezt a cikket mesterséges intelligencia írta.',
            'ai.assisted' => 'Ez a cikk mesterséges intelligencia segítségével készült.',
            'ai.short' => 'MI',
            'chart.data' => 'Az adatok táblázatban',
            'news.none' => 'Itt még nincs hír.',
            'sources.one' => 'Forrás',
            'sources.many' => 'Források',
        ],
    ];

    /**
     * @param string $language such as hu or en-GB
     */
    public static function get(string $text, string $language): string
    {
        $texts = self::TEXTS[explode('-', $language)[0]] ?? self::TEXTS[self::FALLBACK];

        return $texts[$text] ?? throw new \LogicException(\sprintf('There is no text named "%s".', $text));
    }
}
