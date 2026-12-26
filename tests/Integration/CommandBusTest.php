<?php

declare(strict_types=1);

namespace Campanella\Tests\Integration;

use Campanella\Access\AccessGuard;
use Campanella\Access\Roles;
use Campanella\Access\Users;
use Campanella\Command\AccessDenied;
use Campanella\Command\Actor;
use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\CommandBus;
use Campanella\Command\CommandError;
use Campanella\Command\CommandLog;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Execution;
use Campanella\Command\LogCommand;
use Campanella\Command\Outcome;
use Campanella\Command\RedoCommand;
use Campanella\Command\Registry;
use Campanella\Command\UndoCommand;
use Campanella\Console\ExecCommand;
use Campanella\Database\Migrations;
use Campanella\Site\ConfigResetCommand;
use Campanella\Site\ConfigSetCommand;
use Campanella\Site\Settings;
use Symfony\Component\Console\Tester\CommandTester;

final class CommandBusTest extends DatabaseTestCase
{
    private Registry $registry;
    private CommandBus $bus;

    protected function setUp(): void
    {
        parent::setUp();
        new Migrations($this->connection, \dirname(__DIR__, 2) . '/database/migrations')->migrate();

        $log = new CommandLog($this->connection);
        $roles = new Roles($this->connection);
        $this->bus = new CommandBus($this->connection, $log, new AccessGuard(new Users($this->connection, $roles), $roles));
        $this->registry = new Registry();
        $this->registry->add(
            new UndoCommand($log),
            new RedoCommand($log),
            new LogCommand($log),
            new ConfigSetCommand(),
            new ConfigResetCommand(),
        );
    }

    public function testACommandIsLogged(): void
    {
        $execution = $this->send('config set site.name "Esti Harang"');

        self::assertSame('Esti Harang', $this->siteName());
        self::assertSame(1, $execution->logId);
        $entry = $this->connection->fetchAssociative('SELECT * FROM command_log');
        self::assertIsArray($entry);
        self::assertSame(
            ['console', 'cli', 'config.edit', 'config.set', '{"name":"site.name","value":"Esti Harang"}', 'succeeded'],
            [$entry['actor'], $entry['source'], $entry['permission'], $entry['command'], $entry['arguments'], $entry['status']],
        );
    }

    public function testDryRunShowsTheChangesButKeepsNothing(): void
    {
        $execution = $this->send('config set site.name Test', dryRun: true);

        self::assertCount(1, $execution->changes);
        self::assertSame('create setting site.name {"name":"site.name","value":"Test"}', $execution->changes[0]->describe());
        self::assertNull($execution->logId);
        self::assertSame('Campanella command-line', $this->siteName());
        self::assertSame(0, $this->logSize());
    }

    public function testUndoAndRedoWalkThroughTheHistory(): void
    {
        $this->send('config set site.name A');
        $this->send('config set site.name B');
        $this->send('config reset site.name');

        $seen = [];
        foreach (['undo', 'undo', 'undo', 'redo', 'redo', 'redo', 'undo'] as $line) {
            $this->send($line);
            $seen[] = $this->siteName();
        }

        $default = 'Campanella command-line';
        self::assertSame(['B', 'A', $default, 'A', 'B', $default, 'B'], $seen);
        self::assertSame(10, $this->logSize());
    }

    public function testNothingLeftToUndoOrRedo(): void
    {
        $this->assertFails('undo', 'There is nothing to undo.');
        $this->assertFails('redo', 'There is nothing to redo.');
        $this->assertFails('undo 99', 'Entry 99 cannot be undone.');
    }

    public function testAnOlderCommandCanBeUndoneIfNothingBuiltOnIt(): void
    {
        $this->send('config set site.name A');
        $this->send('config set site.slogan S');
        $this->send('undo 1');

        $settings = new Settings($this->connection)->all();
        self::assertSame(['Campanella command-line', 'S'], [$settings['site.name'], $settings['site.slogan']]);
    }

    public function testUndoRefusesToOverwriteALaterChange(): void
    {
        $this->send('config set site.name A');
        $this->send('config set site.name B');

        $this->assertFails('undo 1', 'A later command changed the same thing');
        self::assertSame('B', $this->siteName());
        self::assertSame('failed', $this->connection->fetchOne('SELECT status FROM command_log ORDER BY id DESC LIMIT 1'));
    }

    public function testACommandWithoutEffectIsNotOfferedForUndo(): void
    {
        $this->send('config set site.name A');
        $this->send('config set site.name A');
        $this->send('undo');

        self::assertSame('Campanella command-line', $this->siteName());
    }

    public function testAMissingPermissionIsRefusedAndLogged(): void
    {
        $reader = new Actor('ai', 'mcp', ['log.read']);
        try {
            $this->send('config set site.name A', actor: $reader);
            self::fail('The command should have been refused.');
        } catch (AccessDenied) {
        }

        self::assertSame('Campanella command-line', $this->siteName());
        self::assertSame(['ai', 'denied'], $this->connection->fetchNumeric('SELECT actor, status FROM command_log'));
    }

    public function testUndoNeedsThePermissionOfTheOriginalCommand(): void
    {
        $this->send('config set site.name A');

        try {
            $this->send('undo', actor: new Actor('ai', 'mcp', ['log.undo']));
            self::fail('The command should have been refused.');
        } catch (AccessDenied) {
        }
        self::assertSame('A', $this->siteName());
    }

    public function testAFailureInTheMiddleLeavesNothingBehind(): void
    {
        $this->registry->add(new class implements Command {
            public function definition(): Definition
            {
                return new Definition('test.fail', 'test fail', '', 'test');
            }

            public function execute(Arguments $arguments, Context $context): Outcome
            {
                $context->changes->put(Settings::TABLE, ['name' => 'site.name'], ['value' => 'half']);

                throw new CommandError('Stopped halfway.');
            }
        });

        $this->assertFails('test fail', 'Stopped halfway.');
        self::assertSame('Campanella command-line', $this->siteName());
        self::assertSame(1, $this->logSize());
    }

    public function testTheCommandLineTool(): void
    {
        $tester = new CommandTester(new ExecCommand($this->registry, $this->bus));

        self::assertSame(0, $tester->execute(['words' => ['config', 'set', 'site.name', 'Esti <b>Harang</b>']]));
        self::assertStringContainsString('#1 site.name is now "Esti <b>Harang</b>".', $tester->getDisplay());
        self::assertSame(0, $tester->execute(['words' => ['config set site.slogan "Two words"']]));
        self::assertSame(0, $tester->execute(['--json' => '{"command":"log","args":{"limit":1}}']));
        self::assertStringContainsString('Two words', $tester->getDisplay());
        self::assertSame(1, $tester->execute(['words' => ['config', 'set', 'site.colour', 'red']]));
        self::assertStringContainsString('There is no setting named "site.colour".', $tester->getDisplay());
    }

    public function testAMissingSchemaIsExplained(): void
    {
        $this->connection->executeStatement('DROP TABLE command_log');
        $tester = new CommandTester(new ExecCommand($this->registry, $this->bus));

        self::assertSame(1, $tester->execute(['words' => ['log']]));
        self::assertStringContainsString('database:migrate', $tester->getDisplay());
    }

    private function send(string $line, bool $dryRun = false, ?Actor $actor = null): Execution
    {
        return $this->bus->dispatch($this->registry->fromText($line), $actor ?? Actor::commandLine(), $dryRun);
    }

    private function assertFails(string $line, string $message): void
    {
        try {
            $this->send($line);
        } catch (CommandError $error) {
            self::assertStringContainsString($message, $error->getMessage());

            return;
        }
        self::fail('The command should have failed.');
    }

    private function siteName(): string
    {
        return new Settings($this->connection)->all()['site.name'];
    }

    private function logSize(): int
    {
        $count = $this->connection->fetchOne('SELECT COUNT(*) FROM command_log');

        return \is_int($count) ? $count : -1;
    }
}
