<?php

declare(strict_types=1);

namespace Campanella\Routing;

use Campanella\Content\Selection;

/**
 * An address with the layout it shows and, optionally, the content for the content block of the layout.
 */
final readonly class Route
{
    public function __construct(
        public PathPattern $pattern,
        public string $layout,
        public string $template,
        public string $title,
        public ?Selection $selection,
    ) {}
}
