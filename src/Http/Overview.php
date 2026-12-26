<?php

declare(strict_types=1);

namespace Campanella\Http;

use Campanella\Ai\Proposals;
use Campanella\Command\Actor;
use Campanella\Content\Articles;
use Campanella\Content\ContentAddresses;
use Campanella\Content\ContentQuery;
use Campanella\Navigation\Menu;
use Campanella\Navigation\Menus;
use Campanella\News\Reports;
use Campanella\News\Source;
use Campanella\News\Sources;
use Campanella\Routing\Route;
use Campanella\Routing\Routes;

/**
 * Collects what the start page of the admin area shows about the site.
 */
final readonly class Overview
{
    private const int ARTICLES = 20;
    private const int NEWS = 15;
    /** Seconds after which a source should have been fetched if the scheduled task runs. */
    private const int VERY_LATE = 7200;

    public function __construct(
        private Articles $articles,
        private Routes $routes,
        private Menus $menus,
        private ContentAddresses $addresses,
        private Proposals $proposals,
        private Sources $sources,
        private Reports $reports,
    ) {}

    /**
     * @return array<string, mixed> a part is null if the user may not read it
     */
    public function for(Actor $actor): array
    {
        $now = new \DateTimeImmutable();
        $sources = $actor->can('source.read') ? $this->sources->all() : null;
        $routes = $actor->can('route.read') ? $this->routes->all() : null;

        return [
            'proposals' => $actor->can('proposal.decide') ? $this->proposals->pending() : null,
            'sources' => $sources,
            'news' => $actor->can('news.read') ? $this->reports->latest(self::NEWS) : null,
            'waiting_news' => $actor->can('news.read') ? $this->reports->waiting() : [],
            'fetching_works' => !array_any(
                $sources ?? [],
                static fn(Source $source): bool => $source->triedAt === null ? $source->isDue($now) : $source->lateness($now) > self::VERY_LATE,
            ),
            'articles' => $actor->can('content.read') ? [
                'newest' => $this->articles->newest(self::ARTICLES),
                'counts' => $this->articles->counts(),
                'pattern' => $this->addresses->pattern(ContentQuery::Article),
            ] : null,
            'routes' => $routes,
            'has_front_page' => $routes === null || array_any($routes, static fn(Route $route): bool => $route->pattern->path === '/'),
            'layouts_readable' => $actor->can('layout.read'),
            'menus' => $actor->can('menu.read')
                ? array_map(fn(string $name): Menu => $this->menus->get($name), $this->menus->names())
                : null,
        ];
    }
}
