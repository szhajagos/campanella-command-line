<?php

declare(strict_types=1);

namespace Campanella\Ai;

use Campanella\Access\User;
use Campanella\Access\Users;
use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\CommandError;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class AiCreateCommand implements Command
{
    private const int DEFAULT_LIMIT = 20;

    public function __construct(private Users $users) {}

    public function definition(): Definition
    {
        return new Definition('ai.create', 'ai create {user}', 'Creates a user for an AI assistant, which connects without a password', 'ai.manage', [
            new Parameter('user', ParameterType::Name, 'Name of the AI user, such as claude'),
            ...AiOptions::parameters(),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        if (!$context->changes->exists(Users::TABLE, ['id' => User::FIRST_ID])) {
            throw new CommandError('Create your own account first, because the first user may do everything: user create <name>');
        }
        $name = $this->users->checkNewName($arguments->text('user'));
        $values = [
            'ai_mode' => AiMode::Suggest->value,
            'ai_limit' => self::DEFAULT_LIMIT,
            ...AiOptions::given($arguments),
        ];
        $context->changes->createWithId(Users::TABLE, ['name' => $name, 'blocked' => 0, 'created_at' => gmdate('Y-m-d H:i:s'), ...$values]);

        return new Outcome(\sprintf(
            'The AI user "%s" exists now: %s. Give it a role that says what it may do: user %1$s add-role <role>',
            $name,
            AiMode::from($values['ai_mode'])->describe($values['ai_limit']),
        ));
    }
}
