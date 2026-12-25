<?php

declare(strict_types=1);

namespace Campanella\Routing;

use Campanella\Command\Arguments;
use Campanella\Command\CommandError;
use Campanella\Layout\Layouts;
use Campanella\View\Templates;

/**
 * Checks the settings that "route create" and "route set" have in common.
 */
final readonly class RouteOptions
{
    private const int MAXIMUM_TITLE_LENGTH = 255;

    public function __construct(
        private Layouts $layouts,
        private Templates $templates,
    ) {}

    /**
     * @return array<string, string> only the ones that were given
     */
    public function given(Arguments $arguments): array
    {
        $values = [];

        $layout = $arguments->optionalText('layout');
        if ($layout !== null) {
            $values['layout'] = $this->layouts->get($layout)->name;
        }

        $template = $arguments->optionalText('template');
        if ($template !== null) {
            if (!\in_array($template, $this->templates->names(), true)) {
                throw new CommandError(\sprintf(
                    'There is no template named "%s". Available: %s.',
                    $template,
                    implode(', ', $this->templates->names()),
                ));
            }
            $values['template'] = $template;
        }

        $title = $arguments->optionalText('title');
        if ($title !== null) {
            if (mb_strlen($title) > self::MAXIMUM_TITLE_LENGTH) {
                throw new CommandError(\sprintf('The title can be at most %d characters long.', self::MAXIMUM_TITLE_LENGTH));
            }
            $values['title'] = $title;
        }

        return $values;
    }
}
