<?php

declare(strict_types=1);

namespace Campanella\Tests\Integration;

use Campanella\Command\Actor;

final class ChartTest extends SiteTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->send('config set site.language hu');
        $this->send('layout create home');
        $this->send('layout home add-region main');
        $this->send('block create region=main type=content');
        $this->send('route create / layout=home');
        $this->send('route bind / show=latest-news');
        $this->send('route create /news/{slug} layout=home');
        $this->send('route bind /news/{slug} show=article');
    }

    public function testAnArticleShowsItsChartsAfterItIsPublished(): void
    {
        $this->send('chart create prices type=line title="Árak <1>" unit=% source="KSH https://ksh.example/a" data="2026-10: 2.0' . "\n" . '2026-11: 2.2"');
        $this->send('chart create votes type=bar title=Szavazatok highlight=Igen source=Jegyzőkönyv data="Igen: 133' . "\n" . 'Nem: 47"');
        $this->send('article create a title=A body=Szöveg');
        $this->send('article publish a');
        $this->send('article set a charts="prices votes"');
        self::assertStringNotContainsString('<figure', $this->html('/news/a'));

        $this->send('article publish a');
        $html = $this->html('/news/a');
        self::assertStringContainsString('Árak &lt;1&gt;', $html);
        self::assertStringContainsString('<title>2026. november: 2,2%</title>', $html);
        self::assertStringContainsString('<a href="https://ksh.example/a" rel="noopener">KSH</a>', $html);
        self::assertStringContainsString('<dd class="chart-other">', $html);
        self::assertGreaterThan(strpos($html, 'Szöveg'), strpos($html, 'Szavazatok'));
        self::assertStringNotContainsString('style=', $html);

        $list = $this->html('/');
        self::assertStringContainsString('Árak', $list);
        self::assertStringNotContainsString('Szavazatok', $list);

        $this->send('article set a charts=""');
        $this->send('article publish a');
        self::assertStringNotContainsString('<figure', $this->html('/news/a'));
    }

    public function testEveryTypeCanStandInABlock(): void
    {
        foreach ([
            'dots' => "Betöltve: 12\nÜres: 29\nMás: 0",
            'timeline' => "2026-12-15: Ülés\n2029: Kész",
            'figures' => '745 900 Ft: átlagkereset',
            'bar' => 'Nulla: 0',
            'line' => "2026-Q1: 1\n2026-Q2: -1",
        ] as $type => $data) {
            $this->send(\sprintf('chart create c-%s type=%1$s title=T source=KSH data="%s"', $type, $data));
            $this->send(\sprintf('block create region=main type=chart chart=c-%s', $type));
        }

        $html = $this->html('/');
        self::assertSame(41, preg_match_all('/<circle class="chart-part-\d" cx="\d+" cy="\d+" r="7"/', $html));
        self::assertStringContainsString('<strong>2026. december 15.</strong> <span>Ülés</span>', $html);
        self::assertStringContainsString('<dt>745 900 Ft</dt>', $html);
        self::assertStringContainsString('<title>2026. 2. negyedév: −1</title>', $html);
    }

    public function testChangesAreVisibleAtOnceAndCanBeUndone(): void
    {
        $this->send('chart create votes type=bar title=Szavazatok source=X data="Igen: 1"');
        $this->send('block create region=main type=chart chart=votes');
        $this->send('chart set votes data="Igen: 2" source=https://www.b.example/c');

        self::assertStringContainsString('>b.example</a>', $this->html('/'));
        $this->send('undo');
        self::assertStringNotContainsString('b.example', $this->html('/'));

        $writer = new Actor('writer', 'web', ['content.write']);
        $this->assertFails('chart set votes title=B', 'content.publish', $writer);
    }

    public function testMistakesAreExplained(): void
    {
        $this->assertFails('chart create a type=pie title=A source=X data="A: 1"', 'Available: line, bar, dots, timeline, figures.');
        $this->assertFails('chart create a type=bar title=A data="A: 1"', '"source" is missing');
        $this->assertFails('chart create a type=bar title=A source="" data="A: 1"', 'The source is a name');
        $this->assertFails('chart create a type=bar title=A source=X data="A: 1" highlight=B', 'No line of the data has the label "B"');
        $this->assertFails('chart create a type=dots title=A source=X data="A: 1' . "\n" . 'B: 1" unit=%', 'has no "unit"');
        $this->assertFails('chart set a title=B', 'There is no chart named "a"');
        $this->assertFails('article create a title=A charts=missing', 'There is no chart named "missing"');
        $this->assertFails('block create region=main type=chart', 'needs "chart"');
        $this->assertFails('block create region=main type=chart chart=missing', 'There is no chart named "missing"');
    }

    public function testAChartInUseCannotBeRemoved(): void
    {
        $this->send('chart create a type=bar title=A source=X data="A: 1"');
        $this->send('article create first title=A body=B charts=a');
        $this->assertFails('chart remove a', 'still in use by: first');
        $this->send('article set first charts=""');
        $this->send('block create region=main type=chart chart=a');
        $this->assertFails('chart remove a', 'still shown by block');
        self::assertSame('a', $this->send('chart list')->outcome->rows[0]['chart']);
        $this->send('undo');
        $this->send('chart remove a');

        // The first revision still names it.
        $this->send('article restore first 1');
        $this->send('article publish first');
        self::assertStringNotContainsString('<figure', $this->html('/news/first'));
    }

    public function testATopicHasAHeadingAndIsMarkedInTheMenu(): void
    {
        $this->send('tag create Sport');
        $this->send('menu create main');
        $this->send('menu main add-item label=Sport address=/sport');
        $this->send('block create region=main type=menu menu=main');
        $this->send('route create /sport layout=home title=Any');
        $this->send('route bind /sport show=latest-news tag=sport');
        self::assertStringContainsString('Itt még nincs hír.', $this->html('/sport'));

        $this->send('article create a title=A body=B');
        $this->send('article tag a sport');
        $this->send('article publish a');
        self::assertStringContainsString('<h1 class="topic-title">Sport</h1>', $this->html('/sport'));
        $html = $this->html('/news/a');
        self::assertStringContainsString('<li><a href="/sport">Sport</a></li>', $html);
        self::assertStringContainsString('<a class="nav-link active" href="/sport" aria-current="true">Sport</a>', $html);
    }
}
