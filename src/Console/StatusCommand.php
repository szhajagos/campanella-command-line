<?php

declare(strict_types=1);

namespace Campanella\Console;

use Campanella\Core\SystemStatus;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'system:status', description: 'Checks PHP, the database connection and the database schema')]
final class StatusCommand extends Command
{
    public function __construct(private readonly SystemStatus $status)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $rows = [];
        $healthy = true;
        foreach ($this->status->check() as $item) {
            $rows[] = [
                $item->name,
                $item->healthy ? '<info>OK</info>' : '<error>FAILED</error>',
                OutputFormatter::escape($item->detail),
            ];
            $healthy = $healthy && $item->healthy;
        }

        new SymfonyStyle($input, $output)->table(['Check', 'Result', 'Details'], $rows);

        return $healthy ? Command::SUCCESS : Command::FAILURE;
    }
}
