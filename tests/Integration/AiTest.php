<?php

declare(strict_types=1);

namespace Campanella\Tests\Integration;

use Campanella\Access\AccessGuard;
use Campanella\Access\Passwords;
use Campanella\Access\Roles;
use Campanella\Access\Users;
use Campanella\Ai\Assistant;
use Campanella\Ai\Proposals;
use Campanella\Command\Actor;
use Campanella\Command\CommandBus;
use Campanella\Command\CommandError;
use Campanella\Command\CommandLog;
use Campanella\Command\Execution;
use Campanella\Command\Runner;

final class AiTest extends SiteTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->send('user create anna');
        $this->send('role create writer');
        $this->send('role writer grant content.read');
        $this->send('role writer grant content.write');
        $this->send('role writer grant log.undo');
        $this->send('ai create claude');
        $this->send('user claude add-role writer');
    }

    public function testTheFirstUserIsAPerson(): void
    {
        $this->connection->executeStatement('DELETE FROM user_role');
        $this->connection->executeStatement('DELETE FROM user');

        $this->assertFails('ai create claude', 'Create your own account first');
    }

    public function testAnAiUserHasNoPassword(): void
    {
        $this->expectExceptionMessage('is an AI user and has no password');

        new Passwords($this->connection)->set($this->users()->get('claude'), 'correct horse battery');
    }

    public function testRemovingAndUndoKeepTheMode(): void
    {
        $this->send('ai set claude mode=limited limit=7');
        $this->send('user remove claude');
        $this->send('undo');

        $row = $this->send('ai list')->outcome->rows[0];
        self::assertSame(['claude', 'limited', 7, 'writer'], [$row['user'], $row['mode'], $row['limit_per_hour'], $row['roles']]);
        $this->assertFails('ai set anna mode=full', 'is not an AI user');
        $this->assertFails('ai set claude mode=wild', 'There is no mode');
        $this->assertFails('ai set claude limit=0', 'between 1 and 1000');
    }

    public function testNoRoleLetsAnAiUserManageRights(): void
    {
        $this->send('role create boss');
        $this->send('role boss grant all');
        $this->send('user claude add-role boss');
        $this->send('ai set claude mode=full');
        $this->send('user create bela');
        $block = $this->send('user block bela')->logId;
        $claude = $this->users()->get('claude')->actor(Actor::MCP);

        self::assertTrue($claude->can('config.edit'));
        foreach (['user create eve', 'user claude add-role writer', 'role writer grant all', 'ai set claude mode=full', 'proposal approve 1', "undo $block"] as $line) {
            $this->assertFails($line, 'This needs the', $claude);
        }
    }

    public function testInTheSuggestModeChangesWait(): void
    {
        $id = $this->ask('article create first title=First body=Text', 'A first article');

        self::assertSame(1, $id);
        self::assertSame(0, $this->rows('article'));
        self::assertStringContainsString('first', $this->proposals()->get(1)->preview);
        self::assertIsArray($this->ask('article list'));

        $message = $this->send('proposal approve 1')->outcome->message;
        self::assertStringContainsString('Proposal 1 is approved:', $message);
        self::assertSame(1, $this->rows('article'));
        self::assertSame(
            ['claude', 'approved'],
            $this->connection->fetchNumeric("SELECT actor, source FROM command_log WHERE command = 'article.create'"),
        );
        $this->assertFails('proposal approve 1', 'decided already');

        $this->send('undo');
        self::assertSame(0, $this->rows('article'));
        self::assertSame('approved', $this->proposals()->get(1)->status);
    }

    public function testScriptsAreApprovedAsAWhole(): void
    {
        $this->ask("article create a title=A\narticle create b title=B");
        $this->send('article create b title=Mine');

        $this->assertFails('proposal approve 1', 'Line 2');
        self::assertSame(1, $this->rows('article'));
        self::assertSame('pending', $this->proposals()->get(1)->status);

        $this->send('article remove b');
        $this->send('proposal approve 1');
        self::assertSame(2, $this->rows('article'));
        $this->send('undo');
        self::assertSame(0, $this->rows('article'));
    }

    public function testADryRunDecidesNothing(): void
    {
        $this->ask('article create a title=A');
        $this->send('proposal approve 1', dryRun: true);

        self::assertSame(0, $this->rows('article'));
        self::assertSame('pending', $this->proposals()->get(1)->status);
    }

    public function testRejecting(): void
    {
        $this->ask('article create a title=A');
        $this->send('proposal reject 1 reason="Too short"');

        self::assertSame(0, $this->rows('article'));
        $row = $this->send('proposal show 1', $this->users()->get('claude')->actor(Actor::MCP))->outcome->rows[0];
        self::assertSame(['rejected', 'console', 'Too short'], [$row['status'], $row['decided_by'], $row['answer']]);
        $this->assertFails('proposal approve 1', 'decided already');
        $this->assertFails('proposal reject 9', 'There is no proposal 9');
    }

    public function testApprovingNeedsThePermissionsOfTheCommands(): void
    {
        $this->ask('article create a title=A');
        $this->send('role create reviewer');
        $this->send('role reviewer grant proposal.decide');
        $this->send('user create bela');
        $this->send('user bela add-role reviewer');

        $this->assertFails('proposal approve 1', 'content.write', $this->users()->get('bela')->actor(Actor::WEB));
        $this->send('role reviewer grant content.write');
        $this->send('user block claude');
        $this->assertFails('proposal approve 1', 'is blocked', $this->users()->get('bela')->actor(Actor::WEB));
        $this->send('user unblock claude');
        $this->send('proposal approve 1', $this->users()->get('bela')->actor(Actor::WEB));
        self::assertSame(1, $this->rows('article'));
    }

    public function testMistakesAndMissingPermissionsAreReportedAtOnce(): void
    {
        $this->assertRefused('article create a', 'title');
        $this->assertRefused('config set site.name X', 'config.edit');
        $this->assertRefused('undo', 'Give the id');

        self::assertSame(0, $this->rows('proposal'));
        self::assertSame(['config.set', 'denied'], $this->connection->fetchNumeric('SELECT command, status FROM command_log ORDER BY id DESC LIMIT 1'));
        self::assertFalse($this->connection->isTransactionActive());
    }

    public function testTheLimitedMode(): void
    {
        $this->send('ai set claude mode=limited limit=3');

        self::assertIsArray($this->ask("article create a title=A\narticle create b title=B"));
        self::assertIsInt($this->ask("article create c title=C\narticle create d title=D"));
        self::assertIsArray($this->ask('article create c title=C'));
        self::assertSame(2, $this->ask('article create d title=D'));
        self::assertSame(3, $this->rows('article'));

        $this->connection->executeStatement('UPDATE command_log SET executed_at = executed_at - INTERVAL 61 MINUTE');
        self::assertIsArray($this->ask('article create d title=D'));
        $this->assertRefused('article create d title=D', 'already');
        self::assertFalse($this->connection->isTransactionActive());
    }

    public function testTheFullModeRunsAtOnce(): void
    {
        $this->send('ai set claude mode=full');

        self::assertIsArray($this->ask('article create a title=A'));
        self::assertIsArray($this->ask('undo'));
        self::assertSame(0, $this->rows('article'));
    }

    public function testReadingAndPreviewingChangeNothing(): void
    {
        $this->send('ai set claude mode=full');
        $claude = $this->users()->get('claude');
        $this->assistant()->preview($claude, 'article create a title=A');
        try {
            $this->assistant()->read($claude, "article list\narticle create a title=A");
            self::fail('It should have been refused.');
        } catch (CommandError $error) {
            self::assertStringContainsString('"article.create" can change the site', $error->getMessage());
        }

        self::assertSame(0, $this->rows('article'));
    }

    public function testTheQueueHasAnEnd(): void
    {
        $this->connection->executeStatement("INSERT INTO proposal (user_id, created_at, commands, note, preview) SELECT 2, UTC_TIMESTAMP(), 'x', '', '' FROM seq_1_to_50");

        $this->assertRefused('article create a title=A', '50 proposals are waiting');
    }

    public function testTheExampleScript(): void
    {
        $this->send('user remove claude');
        $script = (string) file_get_contents(\dirname(__DIR__, 2) . '/docs/examples/ai-user.ccl');
        new Runner($this->kernel->commands(), $this->kernel->commandBus())->run($script, Actor::commandLine());

        self::assertSame('AI, suggest', $this->send('user list')->outcome->rows[1]['type']);
        self::assertStringContainsString('never gets: user.manage', $this->send('user show claude')->outcome->message);
    }

    /**
     * @return list<Execution>|int
     *
     * @phpstan-impure
     */
    private function ask(string $commands, string $note = ''): array|int
    {
        return $this->assistant()->run($this->users()->get('claude'), $commands, $note);
    }

    private function assertRefused(string $commands, string $message): void
    {
        try {
            $this->ask($commands);
        } catch (CommandError $error) {
            self::assertStringContainsString($message, $error->getMessage());

            return;
        }
        self::fail('The commands should have been refused.');
    }

    private function assistant(): Assistant
    {
        return new Assistant(
            $this->connection,
            new Runner($this->kernel->commands(), new CommandBus(
                $this->connection,
                new CommandLog($this->connection),
                new AccessGuard($this->users(), new Roles($this->connection)),
            )),
            new CommandLog($this->connection),
            $this->proposals(),
        );
    }

    private function proposals(): Proposals
    {
        return new Proposals($this->connection);
    }

    private function users(): Users
    {
        return new Users($this->connection, new Roles($this->connection));
    }

    /**
     * @phpstan-impure
     */
    private function rows(string $table): int
    {
        $count = $this->connection->fetchOne("SELECT COUNT(*) FROM $table");

        return \is_int($count) ? $count : -1;
    }
}
