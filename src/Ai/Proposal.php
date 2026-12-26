<?php

declare(strict_types=1);

namespace Campanella\Ai;

/**
 * Commands that an AI user would like to run.
 */
final readonly class Proposal
{
    public const string PENDING = 'pending';
    public const string APPROVED = 'approved';
    public const string REJECTED = 'rejected';

    /**
     * @param string $note    why, in the words of the AI user
     * @param string $preview what a dry run answered at the time of the proposal
     * @param string $answer  what the person said when rejecting it
     */
    public function __construct(
        public int $id,
        public string $user,
        public string $createdAt,
        public string $commands,
        public string $note,
        public string $preview,
        public string $status,
        public ?string $decidedBy,
        public ?string $decidedAt,
        public string $answer,
    ) {}
}
