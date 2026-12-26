<?php

declare(strict_types=1);

namespace Campanella\Tests\Integration;

use Campanella\Command\Actor;
use Campanella\Command\CommandError;
use Campanella\Command\Execution;
use Campanella\Core\Kernel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Drives the whole system: commands in, pages out.
 */
abstract class SiteTestCase extends DatabaseTestCase
{
    protected Kernel $kernel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->kernel = new Kernel(\dirname(__DIR__, 2), self::configuration());
        $this->projectMigrations()->migrate();
    }

    protected function send(string $line, ?Actor $actor = null, bool $dryRun = false): Execution
    {
        return $this->kernel->commandBus()->dispatch($this->kernel->commands()->fromText($line), $actor ?? Actor::commandLine(), $dryRun);
    }

    protected function assertFails(string $line, string $message, ?Actor $actor = null): void
    {
        try {
            $this->send($line, $actor);
        } catch (CommandError $error) {
            self::assertStringContainsString($message, $error->getMessage());

            return;
        }
        self::fail('The command should have failed.');
    }

    protected function get(string $address): Response
    {
        return $this->kernel->frontController()->handle(Request::create($address));
    }

    protected function html(string $address): string
    {
        $response = $this->get($address);
        self::assertSame(200, $response->getStatusCode());

        return (string) $response->getContent();
    }
}
