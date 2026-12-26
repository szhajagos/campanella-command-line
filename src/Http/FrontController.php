<?php

declare(strict_types=1);

namespace Campanella\Http;

use Campanella\Chart\Charts;
use Campanella\Content\Articles;
use Campanella\Content\ContentAddresses;
use Campanella\Content\ContentQuery;
use Campanella\Content\NewsItem;
use Campanella\Content\Tags;
use Campanella\Core\SystemStatus;
use Campanella\Core\Version;
use Campanella\Layout\Layouts;
use Campanella\Navigation\Menus;
use Campanella\Routing\RouteMatch;
use Campanella\Routing\Routes;
use Campanella\Site\Settings;
use Campanella\View\Templates;
use Symfony\Component\HttpFoundation\Exception\RequestExceptionInterface;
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

    /**
     * @param list<Area> $areas
     */
    public function __construct(
        private Routes $routes,
        private Layouts $layouts,
        private Articles $articles,
        private Tags $tags,
        private Charts $charts,
        private Menus $menus,
        private ContentAddresses $addresses,
        private Settings $settings,
        private Templates $templates,
        private SystemStatus $status,
        private array $areas,
        private bool $debug,
    ) {}

    public function handle(Request $request): Response
    {
        $address = rawurldecode($request->getPathInfo());
        $area = array_find($this->areas, static fn(Area $area): bool => $area->owns($address));
        if ($area === null && !$request->isMethodSafe()) {
            return $this->text('Method not allowed.', Response::HTTP_METHOD_NOT_ALLOWED, ['Allow' => 'GET, HEAD']);
        }
        if ($address === self::STATUS_PATH) {
            return $this->status($request);
        }

        try {
            if ($area !== null) {
                return $area->handle($request, $address) ?? $this->notFound();
            }

            $match = $this->routes->match($address);
            if ($match !== null) {
                return $this->page($match, $address) ?? $this->notFound();
            }

            $withoutSlash = rtrim($address, '/');
            if ($withoutSlash !== $address && $withoutSlash !== '' && $this->routes->match($withoutSlash) !== null) {
                return new RedirectResponse(
                    $request->getBaseUrl() . rtrim($request->getPathInfo(), '/'),
                    Response::HTTP_MOVED_PERMANENTLY,
                );
            }
        } catch (RequestExceptionInterface) {
            return $this->text('The request is malformed.', Response::HTTP_BAD_REQUEST);
        } catch (\Doctrine\DBAL\Exception $exception) {
            error_log((string) $exception);
            if (!$this->debug) {
                return $this->text('The site is temporarily unavailable.', Response::HTTP_SERVICE_UNAVAILABLE);
            }

            return $this->status($request, Response::HTTP_SERVICE_UNAVAILABLE);
        }

        // A new installation has no start page yet.
        return $address === '/' ? $this->status($request) : $this->notFound();
    }

    private function notFound(): Response
    {
        return $this->text('Page not found.', Response::HTTP_NOT_FOUND);
    }

    /**
     * @return Response|null null if the address belongs to an article or tag that visitors cannot see
     */
    private function page(RouteMatch $match, string $address): ?Response
    {
        $selection = $match->route->selection;
        $article = $tag = null;
        if ($selection?->query === ContentQuery::Article) {
            $article = $this->articles->published($match->variables['slug']);
        } elseif ($selection?->query === ContentQuery::Tag) {
            $tag = $this->tags->find($match->variables['tag']);
        }
        if ($article === null && $tag === null && $selection?->query->variable() !== null) {
            return null;
        }

        $layout = $this->layouts->get($match->route->layout);
        $lists = $menus = [];
        foreach ($layout->blocks() as $block) {
            if ($block->selection?->limit !== null) {
                $lists[$block->id] = $this->articles->latestNews($block->selection->limit, $block->selection->tag);
            }
            if ($block->menu !== null) {
                $menus[$block->id] = $this->menus->get($block->menu)->items;
            }
        }

        $news = $selection?->limit === null ? null : $this->articles->latestNews($selection->limit, $tag->slug ?? $selection->tag);
        // The page of a topic needs a heading, also when it is an address of its own.
        $topic = $tag ?? ($selection?->tag === null ? null : $this->tags->find($selection->tag));

        $items = [...$article === null ? [] : [$article->item], ...$news ?? [], ...array_merge(...$lists)];
        $tagSlugs = array_merge(...array_map(static fn(NewsItem $item): array => array_column($item->tags, 'slug'), $items));

        $html = $this->templates->render($match->route->template, [
            'layout' => $layout,
            'settings' => $this->settings->all(),
            'title' => $article->item->title ?? $tag->name ?? $match->route->title,
            'address' => $address,
            'article' => $article,
            'topic' => $topic,
            'news' => $news,
            'lists' => $lists,
            'menus' => $menus,
            'article_pattern' => $this->addresses->pattern(ContentQuery::Article),
            'charts' => $this->charts->named(array_values(array_filter(array_column($layout->blocks(), 'chart')))),
            'tag_addresses' => $this->addresses->ofTags($tagSlugs),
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
