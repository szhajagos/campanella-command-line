<?php

declare(strict_types=1);

namespace Campanella\Console;

use Campanella\Command\CommandError;
use Campanella\News\Keys;
use Campanella\News\Sources;
use Campanella\News\SourceType;
use Doctrine\DBAL\Exception\TableNotFoundException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Not part of the command language, because its commands are logged with everything they were given.
 */
#[AsCommand(name: 'source:key', description: 'Sets the key of an API, or makes a new one for a webhook')]
final class SourceKeyCommand extends Command
{
    public function __construct(private readonly Sources $sources, private readonly Keys $keys)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('source', InputArgument::REQUIRED, 'Name of the source, see source list');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        /** @var string $name */
        $name = $input->getArgument('source');

        try {
            $source = $this->sources->get($name);
            if ($source->type === SourceType::Mail) {
                throw new CommandError('A source of the type mail has no key.');
            }
            if ($source->type === SourceType::Webhook) {
                $key = $this->keys->generate($source);
                $io->success(\sprintf('The new key of "%s" is ready. An earlier one does not work any more.', $source->name));
                $output->writeln(['It is shown only now. The other system has to send it with every request:', '', 'Authorization: Bearer ' . $key, '']);

                return Command::SUCCESS;
            }
            $key = $io->askHidden('Key (it is not shown while you type)');
            $this->keys->set($source, \is_string($key) ? trim($key) : '');
        } catch (CommandError $error) {
            $io->error($error->getMessage());

            return Command::FAILURE;
        } catch (TableNotFoundException) {
            $io->error('The database schema is not up to date. Run: bin/campanella database:migrate');

            return Command::FAILURE;
        }
        $io->success(\sprintf('The key of "%s" is set. Try it: bin/campanella news:fetch %1$s', $source->name));

        return Command::SUCCESS;
    }
}
