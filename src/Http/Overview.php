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
use Campanella\Routing\Route;
use Campanella\Routing\Routes;

/**
 * Collects what the start page of the admin area shows about the site.
 */
final readonly class Overview
{
    private const int ARTICLES = 20;

    public function __construct(
        private Articles $articles,
        private Routes $routes,
        private Menus $menus,
        private ContentAddresses $addresses,
        private Proposals $proposals,
    ) {}

    /**
     * @return array<string, mixed> a part is null if the user may not read it
     */
    public function for(Actor $actor): array
    {
        $routes = $actor->can('route.read') ? $this->routes->all() : null;

        return [
            'proposals' => $actor->can('proposal.decide') ? $this->proposals->pending() : null,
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
