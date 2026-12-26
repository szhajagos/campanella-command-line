<?php

declare(strict_types=1);

namespace Campanella\Console;

use Campanella\Command\CommandError;
use Campanella\News\Fetcher;
use Campanella\News\Sources;
use Doctrine\DBAL\Exception\TableNotFoundException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Meant for a scheduled task. It says nothing if nothing was to do, so that cron sends no mail.
 */
#[AsCommand(name: 'news:fetch', description: 'Fetches the news of the sources whose time has come, or of the given one at once')]
final class NewsFetchCommand extends Command
{
    public function __construct(private readonly Sources $sources, private readonly Fetcher $fetcher)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('source', InputArgument::OPTIONAL, 'Name of a source, see source list');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        /** @var string|null $name */
        $name = $input->getArgument('source');

        try {
            $source = $name === null ? null : $this->sources->get($name);
            if ($source !== null && !$source->type->isFetched()) {
                throw new CommandError(\sprintf('The source "%s" sends its news by itself; it cannot be fetched.', $source->name));
            }
            $results = $source === null ? $this->fetcher->fetchDue() : $this->fetcher->fetchNow($source);
        } catch (CommandError $error) {
            $io->error($error->getMessage());

            return Command::FAILURE;
        } catch (TableNotFoundException) {
            $io->error('The database schema is not up to date. Run: bin/campanella database:migrate');

            return Command::FAILURE;
        }

        if ($results === null) {
            if ($source !== null) {
                $io->note('Another run is still busy. Try again in a minute.');
            }

            return Command::SUCCESS;
        }
        foreach ($results as $fetched => $result) {
            $output->writeln(OutputFormatter::escape(\sprintf('%s: %s', $fetched, $result)));
        }

        // The sources remember their problems; a broken one must not make every run of the task look broken.
        return $source !== null && str_starts_with($results[$source->name] ?? '', 'FAILED') ? Command::FAILURE : Command::SUCCESS;
    }
}
