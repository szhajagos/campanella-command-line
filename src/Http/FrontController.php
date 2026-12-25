<?php

declare(strict_types=1);

namespace Campanella\Http;

use Campanella\Core\SystemStatus;
use Campanella\Core\Version;
use Campanella\Site\Setting;
use Campanella\Site\Settings;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Answers web requests. Until routes exist, only a start page is available.
 */
final readonly class FrontController
{
    public function __construct(
        private SystemStatus $status,
        private Settings $settings,
        private bool $debug,
    ) {}

    public function handle(Request $request): Response
    {
        if ($request->getPathInfo() !== '/') {
            return $this->text('Page not found.', Response::HTTP_NOT_FOUND);
        }

        try {
            $settings = $this->settings->all();
            $lines = array_filter([$settings[Setting::SiteName->value], $settings[Setting::SiteSlogan->value]]);
            $lines[] = '';
        } catch (\Doctrine\DBAL\Exception) {
            // The start page must also work before the database is set up.
            $lines = [];
        }
        $lines[] = Version::NAME . ' is running.';

        // Technical details help an attacker, so they are shown in debug mode only.
        if ($this->debug) {
            $lines[] = '';
            $lines[] = 'Version: ' . Version::NUMBER;
            foreach ($this->status->check() as $item) {
                $lines[] = \sprintf('%s: %s (%s)', $item->name, $item->healthy ? 'OK' : 'FAILED', $item->detail);
            }
            $lines[] = 'Authorization header: ' . ($request->headers->has('Authorization') ? 'received' : 'not sent');
        }

        return $this->text(implode("\n", $lines) . "\n");
    }

    private function text(string $body, int $status = Response::HTTP_OK): Response
    {
        return new Response($body, $status, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
