<?php

declare(strict_types=1);

namespace Campanella\Tests\Integration;

use Campanella\Access\Roles;
use Campanella\Access\Users;
use Campanella\Command\Actor;
use Campanella\Command\CommandError;
use Campanella\Command\Script;

final class AccessTest extends SiteTestCase
{
    public function testTheFirstUserMayDoEverything(): void
    {
        // A dry run uses up an automatic number, but the first user must still become user 1.
        $this->send('user create anna', dryRun: true);
        $this->send('user create anna');
        $this->send('user create bela');

        self::assertSame([1, 2], array_column($this->send('user list')->outcome->rows, 'id'));
        self::assertTrue($this->actor('anna')->can('config.edit'));
        self::assertFalse($this->actor('bela')->can('config.edit'));
        self::assertTrue($this->actor('bela')->can('help.read'));
    }

    public function testNobodyCanDemoteTheFirstUser(): void
    {
        $this->people();

        foreach ([null, $this->actor('anna'), $this->actor('admin')] as $actor) {
            $this->assertFails('user block anna', 'User 1 is protected', $actor);
            $this->assertFails('user remove anna', 'User 1 is protected', $actor);
            $this->assertFails('undo 1', 'User 1 is protected', $actor);
        }
        $this->assertFails('user rename anna other', 'Only they can change', $this->actor('admin'));
        $this->assertFails('user anna add-role editor', 'Only they can change', $this->actor('admin'));

        $this->send('user anna add-role editor');
        $this->assertFails('user anna remove-role editor', 'Only they can change', $this->actor('admin'));
        self::assertTrue($this->actor('anna')->can('config.edit'));

        $this->send('user rename anna annamari', $this->actor('anna'));
        self::assertTrue($this->actor('annamari')->can('config.edit'));
    }

    public function testRolesDecideWhatAUserMayDo(): void
    {
        $this->people();

        $this->send('article create first title=First', $this->actor('editor'));
        $this->assertFails('config set site.name X', 'This needs the "config.edit" permission.', $this->actor('editor'));
        $this->send('config set site.name X', $this->actor('admin'));

        $this->send('role editor revoke content.write');
        $this->assertFails('article create second title=Second', 'content.write', $this->actor('editor'));
    }

    public function testNobodyCanGiveMoreThanTheyHave(): void
    {
        $this->people();
        $manager = $this->actor('manager');

        $this->assertFails('role manager grant config.edit', 'You do not have: config.edit.', $manager);
        $this->assertFails('role manager grant all', 'You do not have: all.', $manager);
        $this->assertFails('user manager add-role administrator', 'You do not have: all.', $manager);
        $this->assertFails('user manager add-role designer', 'You do not have: layout.edit.', $manager);
        foreach (['user block admin', 'user remove admin', 'user rename admin x', 'user admin remove-role administrator', 'user admin add-role editor'] as $line) {
            $this->assertFails($line, 'You do not have', $manager);
        }
        $this->assertFails('role designer revoke layout.edit', 'You do not have: layout.edit.', $manager);
        $this->assertFails('role remove designer', 'You do not have: layout.edit.', $manager);

        $this->send('user create csaba', $manager);
        $this->send('user csaba add-role editor', $manager);
        $this->send('user block csaba', $manager);
        self::assertTrue($this->actor('csaba')->can('content.write'));
    }

    public function testUndoAndRedoCannotGetAroundTheRules(): void
    {
        $this->people();
        $this->send('role manager grant log.undo');
        $this->send('user create csaba');
        $assigned = $this->send('user csaba add-role administrator')->logId;
        $this->send('user csaba remove-role administrator');
        $removed = $this->send('undo')->logId;
        self::assertNotNull($removed);

        $manager = $this->actor('manager');
        $this->assertFails('undo ' . $assigned, 'You do not have: all.', $manager);
        $this->send('undo ' . $assigned);
        $this->assertFails('redo ' . $assigned, 'You do not have: all.', $manager);
        self::assertFalse($this->actor('csaba')->can('config.edit'));
    }

    public function testAScriptIsRefusedAsAWhole(): void
    {
        $this->people();
        $script = Script::parse("role create trick\nuser manager add-role trick\nrole trick grant all", $this->kernel->commands());

        try {
            $this->kernel->commandBus()->dispatchScript($script, $this->actor('manager'));
            self::fail('The script should have been refused.');
        } catch (CommandError $error) {
            self::assertStringContainsString('Line 3: You can only give', $error->getMessage());
        }
        self::assertNotContains('trick', array_column($this->send('role list')->outcome->rows, 'role'));
    }

    public function testUsersAndRolesComeAndGo(): void
    {
        $this->people();

        $this->assertFails('user create editor', 'already a user');
        $this->assertFails('user create console', 'reserved');
        $this->assertFails('user create Anna', 'must be a name');
        $this->assertFails('role create editor', 'already a role');
        $this->assertFails('role editor grant content.eat', 'There is no permission');
        $this->assertFails('role remove editor', 'belongs to these users: editor');
        $this->assertFails('user editor add-role missing', 'There is no role');
        $this->assertFails('user editor remove-role designer', 'does not have the role');

        $this->send('user remove editor');
        self::assertNull($this->users()->find('editor'));
        $this->send('undo');
        self::assertTrue($this->actor('editor')->can('content.write'));

        $this->send('role create empty');
        $this->send('role remove empty');
        $permissions = $this->send('permission list')->outcome->rows;
        self::assertContains(['permission' => 'content.publish', 'commands' => 'article.publish, article.rename, article.unpublish, chart.set'], $permissions);
    }

    public function testTheLogRemembersWhoItWas(): void
    {
        $this->people();
        $this->send('config set site.name X', $this->actor('admin'));

        self::assertSame(
            ['admin', $this->users()->get('admin')->id, 'web'],
            $this->connection->fetchNumeric('SELECT actor, user_id, source FROM command_log ORDER BY id DESC LIMIT 1'),
        );
    }

    public function testHelpListsOnlyWhatTheUserMayRun(): void
    {
        $this->people();
        $commands = array_column($this->send('help', $this->actor('editor'))->outcome->rows, 'command');

        self::assertContains('article.create', $commands);
        self::assertNotContains('user.create', $commands);
    }

    private function people(): void
    {
        $this->kernel->commandBus()->dispatchScript(Script::parse(<<<'CCL'
            user create anna
            role create administrator
            role administrator grant all
            role create editor
            role editor grant content.read
            role editor grant content.write
            role create designer
            role designer grant layout.edit
            role create manager
            role manager grant user.read
            role manager grant user.manage
            role manager grant role.manage
            role manager grant content.read
            role manager grant content.write
            user create admin
            user admin add-role administrator
            user create editor
            user editor add-role editor
            user create manager
            user manager add-role manager
            CCL, $this->kernel->commands()), Actor::commandLine());
    }

    private function actor(string $name): Actor
    {
        return $this->users()->get($name)->actor(Actor::WEB);
    }

    private function users(): Users
    {
        return new Users($this->connection, new Roles($this->connection));
    }
}
