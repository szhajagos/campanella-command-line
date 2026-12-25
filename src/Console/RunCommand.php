<?php

declare(strict_types=1);

namespace Campanella\Console;

use Campanella\Command\Actor;
use Campanella\Command\CommandBus;
use Campanella\Command\CommandError;
use Campanella\Command\Registry;
use Campanella\Command\Script;
use Doctrine\DBAL\Exception\TableNotFoundException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'run', description: 'Runs a script of Campanella commands: all of them, or none if one fails')]
final class RunCommand extends Command
{
    public function __construct(
        private readonly Registry $registry,
        private readonly CommandBus $bus,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('file', InputArgument::REQUIRED, 'The script, usually a .ccl file')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show what would change without changing anything')
            ->addUsage('setup.ccl --dry-run');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        /** @var string $file */
        $file = $input->getArgument('file');
        $dryRun = (bool) $input->getOption('dry-run');

        try {
            $text = is_file($file) ? file_get_contents($file) : false;
            if ($text === false) {
                throw new CommandError(\sprintf('The file "%s" cannot be read.', $file));
            }
            $executions = $this->bus->dispatchScript(Script::parse($text, $this->registry), Actor::commandLine(), $dryRun);
        } catch (CommandError $error) {
            $io->error($error->getMessage());

            return Command::FAILURE;
        } catch (TableNotFoundException) {
            $io->error('The database schema is not up to date. Run: bin/campanella database:migrate');

            return Command::FAILURE;
        }

        foreach ($executions as $execution) {
            ExecutionPrinter::print($execution, $io);
        }
        if ($dryRun) {
            $io->note('Dry run: nothing was changed.');
        } else {
            $io->success(\sprintf('%d command(s) done. To reverse them together: exec undo', \count($executions)));
        }

        return Command::SUCCESS;
    }
}
