<?php

declare(strict_types=1);

namespace Campanella\Http;

use Campanella\Core\SystemStatus;
use Campanella\Core\Version;
use Campanella\Layout\Layouts;
use Campanella\Routing\RouteMatch;
use Campanella\Routing\Routes;
use Campanella\Site\Settings;
use Campanella\View\Templates;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Answers web requests with the page that belongs to the address.
 */
final readonly class FrontController
{
    /** Cannot collide with a route, because their segments do not start with "_". */
    private const string STATUS_PATH = '/_status';

    public function __construct(
        private Routes $routes,
        private Layouts $layouts,
        private Settings $settings,
        private Templates $templates,
        private SystemStatus $status,
        private bool $debug,
    ) {}

    public function handle(Request $request): Response
    {
        if (!$request->isMethodSafe()) {
            return $this->text('Method not allowed.', Response::HTTP_METHOD_NOT_ALLOWED, ['Allow' => 'GET, HEAD']);
        }

        $address = rawurldecode($request->getPathInfo());
        if ($address === self::STATUS_PATH) {
            return $this->status($request);
        }

        try {
            $match = $this->routes->match($address);
            if ($match !== null) {
                return $this->page($match);
            }

            $withoutSlash = rtrim($address, '/');
            if ($withoutSlash !== $address && $withoutSlash !== '' && $this->routes->match($withoutSlash) !== null) {
                return new RedirectResponse(
                    $request->getBaseUrl() . rtrim($request->getPathInfo(), '/'),
                    Response::HTTP_MOVED_PERMANENTLY,
                );
            }
        } catch (\Doctrine\DBAL\Exception $exception) {
            error_log((string) $exception);
            if (!$this->debug) {
                return $this->text('The site is temporarily unavailable.', Response::HTTP_SERVICE_UNAVAILABLE);
            }

            return $this->status($request, Response::HTTP_SERVICE_UNAVAILABLE);
        }

        // A new installation has no start page yet.
        return $address === '/' ? $this->status($request) : $this->text('Page not found.', Response::HTTP_NOT_FOUND);
    }

    private function page(RouteMatch $match): Response
    {
        $html = $this->templates->render($match->route->template, [
            'layout' => $this->layouts->get($match->route->layout),
            'settings' => $this->settings->all(),
            'title' => $match->route->title,
            'variables' => $match->variables,
        ]);

        return new Response($html, Response::HTTP_OK, [
            'Content-Type' => 'text/html; charset=UTF-8',
            // Bootstrap contains its icons as data: images.
            // A second line of defence behind the cleaning of HTML blocks: no scripts at all.
            'Content-Security-Policy' => "default-src 'self'; script-src 'none'; object-src 'none'; base-uri 'none'; img-src 'self' https: data:; media-src 'self' https:; frame-ancestors 'self'",
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function status(Request $request, int $code = Response::HTTP_OK): Response
    {
        $lines = [Version::NAME . ' is running.'];

        // Technical details help an attacker, so they are shown in debug mode only.
        if ($this->debug) {
            $lines[] = '';
            $lines[] = 'Version: ' . Version::NUMBER;
            foreach ($this->status->check() as $item) {
                $lines[] = \sprintf('%s: %s (%s)', $item->name, $item->healthy ? 'OK' : 'FAILED', $item->detail);
            }
        }

        // Lets the hosting tests check a live site, too. Only the sender of the header sees this.
        if ($request->headers->has('Authorization')) {
            $lines[] = 'Authorization header: received';
        }

        return $this->text(implode("\n", $lines) . "\n", $code);
    }

    /**
     * @param array<string, string> $headers
     */
    private function text(string $body, int $status, array $headers = []): Response
    {
        return new Response($body, $status, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            ...$headers,
        ]);
    }
}
