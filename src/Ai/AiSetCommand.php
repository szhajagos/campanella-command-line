<?php

declare(strict_types=1);

namespace Campanella\Ai;

use Campanella\Access\Users;
use Campanella\Command\Arguments;
use Campanella\Command\Command;
use Campanella\Command\CommandError;
use Campanella\Command\Context;
use Campanella\Command\Definition;
use Campanella\Command\Outcome;
use Campanella\Command\Parameter;
use Campanella\Command\ParameterType;

final readonly class AiSetCommand implements Command
{
    public function __construct(private Users $users) {}

    public function definition(): Definition
    {
        return new Definition('ai.set', 'ai set {user}', 'Changes how freely an AI user acts', 'ai.manage', [
            new Parameter('user', ParameterType::Name, 'Name of the AI user'),
            ...AiOptions::parameters(),
        ]);
    }

    public function execute(Arguments $arguments, Context $context): Outcome
    {
        $user = $this->users->getAi($arguments->text('user'));
        $values = AiOptions::given($arguments);
        if ($values === []) {
            throw new CommandError('Give at least one of mode and limit.');
        }
        $context->changes->put(Users::TABLE, ['id' => $user->id], $values);
        $mode = isset($values['ai_mode']) ? AiMode::from($values['ai_mode']) : $user->aiMode;

        return new Outcome(\sprintf('The AI user "%s": %s.', $user->name, $mode?->describe($values['ai_limit'] ?? $user->aiLimit)));
    }
}
