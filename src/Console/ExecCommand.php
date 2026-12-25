<?php

declare(strict_types=1);

namespace Campanella\Console;

use Campanella\Command\Actor;
use Campanella\Command\CommandBus;
use Campanella\Command\CommandError;
use Campanella\Command\Registry;
use Campanella\Command\Token;
use Doctrine\DBAL\Exception\TableNotFoundException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'exec', description: 'Runs a command of the Campanella command language')]
final class ExecCommand extends Command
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
            ->addArgument('words', InputArgument::IS_ARRAY, 'The command, either as separate words or as one quoted text')
            ->addOption('json', null, InputOption::VALUE_REQUIRED, 'The command in JSON form')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show what would change without changing anything')
            ->addUsage('help')
            ->addUsage('config set site.name "Evening Bell"')
            ->addUsage('--dry-run config reset site.name');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        /** @var list<string> $words */
        $words = $input->getArgument('words');
        /** @var string|null $json */
        $json = $input->getOption('json');

        try {
            if ($json !== null && $words !== []) {
                throw new CommandError('Give the command either as words or as JSON, not both.');
            }
            $invocation = match (true) {
                $json !== null => $this->registry->fromJson($json),
                \count($words) === 1 => $this->registry->fromText($words[0]),
                default => $this->registry->fromTokens(array_map(Token::fromWord(...), $words)),
            };
            $execution = $this->bus->dispatch($invocation, Actor::commandLine(), (bool) $input->getOption('dry-run'));
            if ($execution->dryRun) {
                $io->note('Dry run: nothing was changed.');
            }
            ExecutionPrinter::print($execution, $io);
        } catch (CommandError $error) {
            $io->error($error->getMessage());

            return Command::FAILURE;
        } catch (TableNotFoundException) {
            $io->error('The database schema is not up to date. Run: bin/campanella database:migrate');

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
