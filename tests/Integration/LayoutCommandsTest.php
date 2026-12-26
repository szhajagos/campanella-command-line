<?php

declare(strict_types=1);

namespace Campanella\Tests\Integration;

use Campanella\Layout\Layout;
use Campanella\Layout\Layouts;

final class LayoutCommandsTest extends SiteTestCase
{
    public function testALayoutIsBuiltStepByStep(): void
    {
        $this->build();

        $layout = $this->layout();
        self::assertSame(['main', 'sidebar'], array_column($layout->regions, 'name'));
        self::assertSame([8, 4], array_column($layout->region('main')->columns, 'width'));
        self::assertSame(['Lead'], array_column($layout->region('main')->column(2)->blocks, 'content'));
        self::assertSame(['Latest news'], array_column($layout->region('sidebar')->blocks, 'content'));
    }

    public function testEveryStepCanBeUndoneAndRedone(): void
    {
        $this->build();
        $this->send('layout home region main set-column 1 width=6');
        $this->send('block set 1 content=Changed');
        $this->send('block remove 1');
        $complete = $this->layout();

        $steps = 0;
        while (new Layouts($this->connection)->names() !== []) {
            $this->send('undo');
            ++$steps;
        }
        self::assertSame(10, $steps);
        $this->assertFails('undo', 'There is nothing to undo.');

        while ($steps-- > 0) {
            $this->send('redo');
        }
        self::assertEquals($complete, $this->layout());
    }

    public function testNothingThatIsInUseCanBeRemoved(): void
    {
        $this->build();
        $this->send('layout create empty');
        $this->send('route create / layout=empty');

        $this->assertFails('layout remove home', 'something still belongs to it');
        $this->assertFails('layout remove empty', 'something still belongs to it');
        $this->assertFails('layout home remove-region sidebar', 'something still belongs to it');
        $this->assertFails('layout home region main remove-column 2', 'something still belongs to it');
        $this->assertFails('undo 1', 'something still belongs to it');

        $this->send('layout home region main remove-column 1');
        self::assertSame([4], array_column($this->layout()->region('main')->columns, 'width'));
        $this->send('block remove 2');
        $this->send('layout home remove-region sidebar');
        self::assertSame(['main'], array_column($this->layout()->regions, 'name'));
    }

    public function testMistakesAreExplained(): void
    {
        $this->build();

        $this->assertFails('layout create home', 'The layout home already exists');
        $this->assertFails('layout create "Bad Name"', 'must be a name');
        $this->assertFails('layout home add-region main', 'already has a region named "main"');
        $this->assertFails('layout other add-region main', 'There is no layout named "other"');
        $this->assertFails('layout home region main add-column width=13', 'between 1 and 12');
        $this->assertFails('layout home region main set-column 3 width=1', 'It has 2 column(s)');
        $this->assertFails('block create region=main type=video content=x', 'Available: text, html, list, menu, chart, content.');
        $this->assertFails('block create region=nowhere type=text content=x', 'No layout has a region named "nowhere"');
        $this->assertFails('block set 99 content=x', 'There is no block with the id 99');
        $this->assertFails('block remove 99', 'There is no block with the id 99');
    }

    public function testAnAmbiguousRegionNeedsItsLayout(): void
    {
        $this->build();
        $this->send('layout create other');
        $this->send('layout other add-region main');

        $this->assertFails('block create region=main type=text content=x', 'one of: home, other.');
        $this->send('block create region=main layout=other type=text content=x');
        self::assertCount(1, new Layouts($this->connection)->get('other')->region('main')->blocks);
    }

    public function testShow(): void
    {
        $this->build();

        self::assertSame(
            [
                ['region' => 'main', 'column' => '1 (width 8)', 'block' => '', 'type' => '', 'content' => ''],
                ['region' => 'main', 'column' => '2 (width 4)', 'block' => '1', 'type' => 'text', 'content' => 'Lead'],
                ['region' => 'sidebar', 'column' => '', 'block' => '2', 'type' => 'html', 'content' => 'Latest news'],
            ],
            $this->send('layout show home')->outcome->rows,
        );
        self::assertSame([['layout' => 'home', 'regions' => 'main, sidebar']], $this->send('layout list')->outcome->rows);
    }

    private function build(): void
    {
        $this->send('layout create home');
        $this->send('layout home add-region main');
        $this->send('layout home add-region sidebar');
        $this->send('layout home region main add-column width=8');
        $this->send('layout home region main add-column width=4');
        $this->send('block create region=main column=2 type=text content=Lead');
        $this->send('block create region=sidebar type=html content="Latest news"');
    }

    private function layout(): Layout
    {
        return new Layouts($this->connection)->get('home');
    }
}
