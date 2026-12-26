<?php

declare(strict_types=1);

namespace Campanella\Tests\Integration;

final class TagAndMenuTest extends SiteTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->send('layout create home');
        $this->send('layout home add-region main');
        $this->send('block create region=main type=content');
        $this->send('route create / layout=home');
        $this->send('route create /news/{slug} layout=home');
        $this->send('route bind /news/{slug} show=article');
    }

    public function testTagPagesAndFilteredLists(): void
    {
        $this->send('tag create Időjárás');
        $this->send('tag create "Helyi hírek" slug=local');
        foreach (['a', 'b', 'c'] as $slug) {
            $this->send("article create $slug title=Title-$slug lead=x");
            $this->send("article tag $slug " . ($slug === 'b' ? 'local' : 'idojaras'));
        }
        $this->send('article publish a');
        $this->send('article publish b');
        self::assertStringContainsString('Időjárás', $this->html('/news/a'));
        self::assertStringNotContainsString('<a ', $this->html('/news/a'));

        $this->send('route create /cimke/{tag} layout=home');
        $this->send('route bind /cimke/{tag} show=tag');
        self::assertStringContainsString('<a href="/cimke/idojaras">Időjárás</a>', $this->html('/news/a'));

        $html = $this->html('/cimke/idojaras');
        self::assertStringContainsString('<title>Időjárás – ', $html);
        self::assertStringContainsString('<h1 class="topic-title">Időjárás</h1>', $html);
        self::assertStringContainsString('Title-a', $html);
        self::assertStringNotContainsString('Title-b', $html);
        self::assertStringNotContainsString('Title-c', $html);
        self::assertSame(404, $this->get('/cimke/missing')->getStatusCode());

        $this->send('route bind / show=latest-news tag=local');
        self::assertStringContainsString('Title-b', $this->html('/'));
        self::assertStringNotContainsString('Title-a', $this->html('/'));
        $this->send('block create region=main type=list show=latest-news tag=idojaras');
        self::assertStringContainsString('Title-a', $this->html('/'));
        self::assertSame('latest-news tag=idojaras limit=10', $this->send('layout show home')->outcome->rows[1]['content']);
        $this->assertFails('tag remove local', 'something still belongs to it');
    }

    public function testTagCommands(): void
    {
        $this->send('tag create Weather');
        $this->send('article create a title=A');
        $this->send('article tag a weather');
        self::assertSame([], $this->send('article tag a weather')->changes);
        self::assertSame([['tag' => 'weather', 'name' => 'Weather', 'articles' => 1]], $this->send('tag list')->outcome->rows);
        self::assertSame(['weather'], array_column($this->send('article show a')->outcome->rows, 'tags'));

        $this->send('article remove a');
        $this->send('undo');
        self::assertSame(['weather'], array_column($this->send('article show a revision=1')->outcome->rows, 'tags'));
        $this->send('tag remove weather');
        self::assertSame([''], array_column($this->send('article show a')->outcome->rows, 'tags'));
        $this->send('undo');
        $this->send('tag rename weather Forecast');
        self::assertSame('Forecast', $this->send('tag list')->outcome->rows[0]['name']);
        $this->send('article untag a weather');

        $this->assertFails('article untag a weather', 'does not have the tag');
        $this->assertFails('article tag a missing', 'There is no tag "missing"');
        $this->assertFails('tag create weather', 'already a tag "weather"');
        $this->assertFails('tag create " "', '1 to 100');
        $this->assertFails('route bind / show=latest-news tag=missing', 'There is no tag "missing"');
        $this->assertFails('route bind / show=tag', 'needs the variable {tag}');
        $this->assertFails('route bind /news/{slug} show=article tag=weather', 'Only show=latest-news');
    }

    public function testMenus(): void
    {
        $this->send('menu create main');
        $this->send('menu main add-item label="A & B" address=/');
        $this->send('menu main add-item label=Out address=https://example.com/');
        $this->send('menu main add-item label=First address=/news/a position=1');
        $this->send('block create region=main type=menu menu=main');

        $html = $this->html('/');
        self::assertMatchesRegularExpression('~First.*A &amp; B.*Out~s', $html);
        self::assertStringContainsString('<a class="nav-link active" href="/" aria-current="page">A &amp; B</a>', $html);
        self::assertStringContainsString('<a class="nav-link" href="https://example.com/">Out</a>', $html);

        $this->send('menu main move-item 3 position=1');
        $this->send('menu main set-item 1 label=Outside');
        $this->send('menu main remove-item 2');
        self::assertSame(['Outside', 'A & B'], array_column($this->send('menu show main')->outcome->rows, 'label'));
        self::assertSame('Outside, A & B', $this->send('menu list')->outcome->rows[0]['items']);

        foreach (['javascript:alert(1)', '//example.com', '/\example.com', 'news', 'https://', '"/a b"'] as $address) {
            $this->assertFails('menu main add-item label=x address=' . $address, 'The address starts with');
        }
        $this->assertFails('menu main add-item label=x address=/ position=4', 'between 1 and 3');
        $this->assertFails('menu main set-item 1', 'at least one of');
        $this->assertFails('menu main remove-item 3', 'It has 2 item(s)');
        $this->assertFails('menu remove main', 'something still belongs to it');
        $this->assertFails('block create region=main type=menu menu=other', 'There is no menu named "other"');

        $this->send('block remove 2');
        $this->send('menu remove main');
        self::assertSame([], $this->send('menu list')->outcome->rows);
        $this->send('undo');
        self::assertCount(2, $this->send('menu show main')->outcome->rows);
    }

    public function testMoving(): void
    {
        $this->send('layout home add-region side');
        $this->send('layout home region side add-column width=8');
        $this->send('layout home region side add-column width=4');
        foreach (['x', 'y', 'z'] as $text) {
            $this->send("block create region=main type=text content=$text");
        }
        $before = $this->places();

        $this->send('block move 4 position=1');
        self::assertSame(['main//4', 'main//1', 'main//2', 'main//3'], \array_slice($this->places(), 0, 4));
        $this->send('block move 2 region=side column=2');
        $this->send('block move 3 region=side column=2 position=1');
        $this->send('layout home region side move-column 2 position=1');
        $this->send('layout home move-region side position=1');
        $this->send('block move 1 region=side');
        self::assertSame(['side//1', 'side/1 (width 4)/3', 'side/1 (width 4)/2', 'side/2 (width 8)/', 'main//4'], $this->places());

        $this->assertFails('block move 1', 'at least one of');
        $this->assertFails('block move 9 position=1', 'There is no block with the id 9');
        $this->assertFails('block move 4 position=2', 'between 1 and 1');
        $this->assertFails('block move 4 region=side column=3', 'has no column 3');
        $this->assertFails('layout home move-region side position=3', 'between 1 and 2');

        for ($step = 0; $step < 6; ++$step) {
            $this->send('undo');
        }
        self::assertSame($before, $this->places());
    }

    /**
     * @return list<string>
     */
    private function places(): array
    {
        return array_map(
            static fn(array $row): string => $row['region'] . '/' . $row['column'] . '/' . $row['block'],
            $this->send('layout show home')->outcome->rows,
        );
    }
}
