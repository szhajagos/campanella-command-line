<?php

declare(strict_types=1);

namespace Campanella\Console;

use Campanella\Command\CommandError;
use Campanella\News\Inbox;
use Campanella\News\MailReader;
use Campanella\News\Sources;
use Campanella\News\SourceType;
use Campanella\News\UnreadableNews;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * The mail server starts this for every letter.
 *
 * It must not print anything: mail servers send that back to the sender, who may not even have written the letter.
 */
#[AsCommand(name: 'news:receive', description: 'Takes a letter from the standard input as news of a mail source')]
final class NewsReceiveCommand extends Command
{
    /** Tells the mail server to try again later. */
    private const int TRY_LATER = 75;
    private const int MAXIMUM_BYTES = 20 * 1024 * 1024;

    /**
     * @param resource $input
     */
    public function __construct(private readonly Sources $sources, private readonly Inbox $inbox, private $input = \STDIN)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('source', InputArgument::REQUIRED, 'Name of the source, see source list');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var string $name */
        $name = $input->getArgument('source');

        try {
            $letter = (string) stream_get_contents($this->input, self::MAXIMUM_BYTES + 1);
            $source = $this->sources->get($name);
            if ($source->paused || $source->type !== SourceType::Mail) {
                return Command::SUCCESS;
            }
            try {
                if (\strlen($letter) > self::MAXIMUM_BYTES) {
                    throw new UnreadableNews('A letter was refused, because it is too long.');
                }
                $this->inbox->take($source, [MailReader::read($letter, $source->address)]);
                $this->sources->succeeded($source);
            } catch (UnreadableNews $problem) {
                $this->sources->failed($source, $problem->getMessage());
            }
        } catch (CommandError) {
            // The source was removed, but letters still come.
            return Command::SUCCESS;
        } catch (\Throwable $exception) {
            error_log((string) $exception);

            return self::TRY_LATER;
        }

        return Command::SUCCESS;
    }
}
