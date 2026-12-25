<?php

declare(strict_types=1);

namespace Campanella\Console;

use Campanella\Database\Migrations;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'database:migrate', description: 'Brings the database schema up to date')]
final class MigrateCommand extends Command
{
    public function __construct(private readonly Migrations $migrations)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'List the pending migrations without running them');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');
        $versions = $this->migrations->migrate($dryRun);

        if ($versions === []) {
            $io->success('The database schema is up to date.');

            return Command::SUCCESS;
        }

        $io->listing($versions);
        if ($dryRun) {
            $io->note(\sprintf('Dry run: %d migration(s) would be applied, nothing was changed.', \count($versions)));
        } else {
            $io->success(\sprintf('%d migration(s) applied.', \count($versions)));
        }

        return Command::SUCCESS;
    }
}
