<?php

declare(strict_types=1);

namespace Campanella\Tests\Unit\News;

use Campanella\News\Fingerprint;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FingerprintTest extends TestCase
{
    private const string AGENCY = 'Lezárták a 8-as főutat Veszprémnél, mert egy kamion az árokba borult, közölte a rendőrség pénteken. '
        . 'A helyszínelés idejére a forgalmat a környező utakra terelik, a torlódás már több kilométeres mindkét irányban.';

    #[DataProvider('pairs')]
    public function testTheSameNews(string $title, string $text, string $otherTitle, string $otherText, bool $isSame): void
    {
        $a = new Fingerprint($title, $text, new \DateTimeImmutable('2026-01-01 08:00'));
        $b = new Fingerprint($otherTitle, $otherText, new \DateTimeImmutable('2026-01-01 15:00'));

        self::assertSame($isSame, $a->isLike($b));
        self::assertSame($isSame, $b->isLike($a));
    }

    public function testADailyTitleIsNews(): void
    {
        $title = 'Időjárás: esős nap várható az országban';

        self::assertFalse(new Fingerprint($title, '', new \DateTimeImmutable('2026-01-01'))->isLike(new Fingerprint($title, '', new \DateTimeImmutable('2026-01-02'))));
    }

    /**
     * @return iterable<string, array{string, string, string, string, bool}>
     */
    public static function pairs(): iterable
    {
        yield 'title with other case and punctuation' => ['Hóvihar: leállt a vonatközlekedés az északi megyékben', '', 'HÓVIHAR – leállt a vonatközlekedés az északi megyékben!', '', true];
        yield 'other number' => ['Két gól után 2:1 lett a Fradi és az Újpest meccse', '', 'Két gól után 3:1 lett a Fradi és az Újpest meccse', '', false];
        yield 'short titles' => ['Friss időjárás jelentés', '', 'Friss időjárás jelentés', '', false];
        yield 'other news on the same topic' => ['Lezárták a 8-as főutat Veszprémnél', '', 'Megnyitották a 8-as főutat Veszprém és Várpalota között', '', false];
        yield 'text of an agency' => ['Kamion borult az árokba', self::AGENCY, 'Torlódás a 8-ason', 'MTI: ' . self::AGENCY . ' A baleset okát vizsgálják.', true];
        yield 'nothing in common' => ['Kamion borult az árokba', self::AGENCY, 'Új könyvtár nyílt', str_repeat('Kétszázan mentek el a megnyitóra. ', 9), false];
    }
}
