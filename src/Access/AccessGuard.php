<?php

declare(strict_types=1);

namespace Campanella\Access;

use Campanella\Command\AccessDenied;
use Campanella\Command\Actor;
use Campanella\Command\ChangeGuard;

/**
 * Keeps user 1 in power and stops people from giving themselves or others more than they have.
 *
 * It looks at the changes, not at the commands, so undo, redo and scripts cannot get around it.
 */
final readonly class AccessGuard implements ChangeGuard
{
    public function __construct(private Users $users, private Roles $roles) {}

    public function check(Actor $actor, array $changes): void
    {
        $touched = $rolesOfUsers = [];
        foreach ($changes as $change) {
            if ($change->table === Users::TABLE) {
                $id = (int) $change->key['id'];
                $touched[$id] = true;
                if ($id === User::FIRST_ID && $change->before !== null && ($change->after === null || $change->after['blocked'] === 1)) {
                    throw new AccessDenied('User 1 is protected and cannot be blocked or removed.');
                }
            } elseif ($change->table === Users::ROLE_TABLE) {
                $touched[(int) $change->key['user_id']] = true;
                $rolesOfUsers[] = (string) $change->key['role'];
            } elseif ($change->table === Roles::PERMISSION_TABLE) {
                if ($actor->isAi) {
                    throw new AccessDenied('An AI user cannot change roles.');
                }
                $this->mustHold($actor, [(string) $change->key['permission']], 'You can only give or take permissions that you have yourself.');
            }
        }

        if ($actor->isAi && $touched !== []) {
            throw new AccessDenied('An AI user cannot change users or what they may do.');
        }

        foreach (array_keys($touched) as $id) {
            if ($id === User::FIRST_ID && $actor->source !== Actor::COMMAND_LINE && $actor->userId !== $id) {
                throw new AccessDenied('User 1 is protected. Only they can change their account.');
            }
            // The permissions of the user now, and those of every role given or taken just now.
            $user = $this->users->byId($id);
            if ($user !== null && $user->permissions === null) {
                $this->mustHold($actor, [Permissions::ALL], 'This user may do everything, and you may not.');
            }
            $this->mustHold(
                $actor,
                [...$user->permissions ?? [], ...$this->roles->permissions(...$rolesOfUsers)],
                'You can only manage users, and give or take roles, that may do no more than you.',
            );
        }
    }

    /**
     * @param list<string> $permissions
     */
    private function mustHold(Actor $actor, array $permissions, string $rule): void
    {
        $missing = array_filter($permissions, static fn(string $permission): bool => !$actor->can($permission));
        if ($missing !== []) {
            throw new AccessDenied(\sprintf('%s You do not have: %s.', $rule, implode(', ', array_unique($missing))));
        }
    }
}
