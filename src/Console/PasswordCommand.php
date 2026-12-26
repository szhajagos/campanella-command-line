<?php

declare(strict_types=1);

namespace Campanella\Console;

use Campanella\Access\Passwords;
use Campanella\Access\Sessions;
use Campanella\Access\Users;
use Campanella\Command\CommandError;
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
#[AsCommand(name: 'user:password', description: 'Sets the password of a user and signs them out everywhere')]
final class PasswordCommand extends Command
{
    public function __construct(
        private readonly Users $users,
        private readonly Passwords $passwords,
        private readonly Sessions $sessions,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('user', InputArgument::REQUIRED, 'Name of the user');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        /** @var string $name */
        $name = $input->getArgument('user');

        try {
            $user = $this->users->get($name);
            $password = $io->askHidden('New password (it is not shown while you type)');
            $repeated = $io->askHidden('The same again');
            if (!\is_string($password) || $password !== $repeated) {
                throw new CommandError('The two passwords are different, or empty. Nothing was changed.');
            }
            $this->passwords->set($user, $password);
            $this->sessions->endAll($user);
        } catch (CommandError $error) {
            $io->error($error->getMessage());

            return Command::FAILURE;
        } catch (TableNotFoundException) {
            $io->error('The database schema is not up to date. Run: bin/campanella database:migrate');

            return Command::FAILURE;
        }

        $io->success(\sprintf('The password of "%s" is set. They can sign in at /admin.', $user->name));

        return Command::SUCCESS;
    }
}
