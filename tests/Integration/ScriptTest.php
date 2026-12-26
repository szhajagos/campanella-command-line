<?php

declare(strict_types=1);

namespace Campanella\Tests\Integration;

use Campanella\Command\Actor;
use Campanella\Command\CommandError;
use Campanella\Command\Execution;
use Campanella\Command\Script;
use Campanella\Console\RunCommand;
use Campanella\Site\Settings;
use Symfony\Component\Console\Tester\CommandTester;

final class ScriptTest extends SiteTestCase
{
    public function testVariablesQuotesAndComments(): void
    {
        $steps = Script::parse(
            "\u{FEFF}# comment \"\r\nset \$a = 'x y' # why\r\nset \$b=\"<\$a>\"\r\n\r\n"
            . "article create \$b title=\$a lead=\"\\\$a \\\\ \\\"\$b\\\"\r\nsecond\" body='\$a' # end\r\narticle show \$a",
            $this->kernel->commands(),
        );

        self::assertSame([5, 7], array_column($steps, 'line'));
        self::assertSame(
            ['slug' => '<x y>', 'title' => 'x y', 'lead' => "\$a \\ \"<x y>\"\nsecond", 'body' => '$a'],
            $steps[0]->invocation->arguments->values,
        );
    }

    public function testEveryMistakeIsListedBeforeAnythingRuns(): void
    {
        $this->assertScriptFails(
            "layout create a\nlayout create\nset \$x = a b\nlayout create \$y\nundo\nlayout create \"b",
            ['Line 2: The argument "name" is missing', 'Line 3: A variable takes one value', 'Line 4: The variable $y', 'Line 5: A script cannot contain undo', 'Line 6: The quote opened at character 15'],
        );
        $this->assertScriptFails("# nothing\n", ['no commands']);
        self::assertSame([], $this->send('log')->outcome->rows);
    }

    public function testAFailureUndoesTheEarlierCommands(): void
    {
        $this->assertScriptFails("config set site.name A\n\nlayout remove missing", ["Line 3: There is no layout named \"missing\".\nNothing was changed."]);

        self::assertSame('Campanella command-line', $this->siteName());
        self::assertSame(['failed'], array_column($this->send('log')->outcome->rows, 'status'));
    }

    public function testAMissingPermissionStopsTheScript(): void
    {
        $this->assertScriptFails(
            "config set site.name A\nlayout create a",
            ['Line 2: This needs the "layout.edit" permission'],
            new Actor('ai', 'mcp', ['config.edit']),
        );
        self::assertSame('Campanella command-line', $this->siteName());
        self::assertSame(['denied'], array_column($this->send('log')->outcome->rows, 'status'));
    }

    public function testAScriptIsUndoneAndRedoneAsAWhole(): void
    {
        $this->send('config set site.slogan before');
        $this->runScript("config set site.name A\nconfig list\nconfig set site.name B\nlayout create a");
        $this->send('config set site.slogan after');

        self::assertStringContainsString('the script with 3 commands, #2 to #4', $this->send('undo 3')->outcome->message);
        self::assertSame('Campanella command-line', $this->siteName());
        self::assertSame([], $this->send('layout list')->outcome->rows);
        $this->send('undo');
        self::assertSame('before', new Settings($this->connection)->all()['site.slogan']);

        $this->send('redo');
        self::assertSame('Campanella command-line', $this->siteName());
        $this->send('redo');
        self::assertSame('B', $this->siteName());
        self::assertCount(1, $this->send('layout list')->outcome->rows);
        $this->assertFails('redo', 'There is nothing to redo.');
        $this->send('undo 2');
        self::assertSame('Campanella command-line', $this->siteName());
    }

    public function testUndoOfAScriptNeedsEveryPermission(): void
    {
        $this->runScript("config set site.name A\nlayout create a");

        try {
            $this->kernel->commandBus()->dispatch($this->kernel->commands()->fromText('undo'), new Actor('ai', 'mcp', ['log.undo', 'layout.edit']));
            self::fail('The command should have been refused.');
        } catch (CommandError $error) {
            self::assertStringContainsString('config.edit', $error->getMessage());
        }
        self::assertSame('A', $this->siteName());
    }

    public function testTheExampleBuildsAWorkingSite(): void
    {
        $file = \dirname(__DIR__, 2) . '/docs/examples/news-portal.ccl';
        $tester = new CommandTester(new RunCommand($this->kernel->commands(), $this->kernel->commandBus()));

        self::assertSame(0, $tester->execute(['file' => $file, '--dry-run' => true]));
        self::assertStringContainsString('nothing was changed', $tester->getDisplay());
        self::assertSame([], $this->send('layout list')->outcome->rows);
        self::assertSame(1, $tester->execute(['file' => $file . '.missing']));

        self::assertSame(0, $tester->execute(['file' => $file]));
        self::assertStringContainsString('First snow of the winter', $this->html('/'));
        self::assertStringContainsString('<p>More snow is expected in the afternoon.</p>', $this->html('/news/first-snow'));
        self::assertStringContainsString('<h1 class="topic-title">Weather</h1>', $this->html('/tags/weather'));

        $this->send('undo');
        foreach (['article', 'article_tag', 'block', 'layout', 'menu', 'menu_item', 'route', 'setting', 'tag'] as $table) {
            self::assertSame(0, $this->connection->fetchOne('SELECT COUNT(*) FROM ' . $table), $table);
        }
    }

    /**
     * @return list<Execution>
     */
    private function runScript(string $text, ?Actor $actor = null): array
    {
        return $this->kernel->commandBus()->dispatchScript(Script::parse($text, $this->kernel->commands()), $actor ?? Actor::commandLine());
    }

    /**
     * @param list<string> $messages
     */
    private function assertScriptFails(string $text, array $messages, ?Actor $actor = null): void
    {
        try {
            $this->runScript($text, $actor);
        } catch (CommandError $error) {
            foreach ($messages as $message) {
                self::assertStringContainsString($message, $error->getMessage());
            }

            return;
        }
        self::fail('The script should have failed.');
    }

    private function siteName(): string
    {
        return new Settings($this->connection)->all()['site.name'];
    }
}
